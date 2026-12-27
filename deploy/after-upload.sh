#!/bin/sh
# GitHub Actions 가 코드를 올린 뒤 서버에서 실행해요. 처음 배포면 운영 .env(DB 비밀번호는 랜덤)부터 만들어요.
# opcache 가 파일 변경을 보지 않아서 마지막에 php·scheduler 를 재시작해요.
set -e
cd ~/builder
DC="docker compose -f docker-compose.prod.yml"

if [ ! -f .env ]; then
  printf 'MYSQL_DATABASE=builder\nMYSQL_USER=builder\nMYSQL_PASSWORD=%s\nMYSQL_ROOT_PASSWORD=%s\n' \
    "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" > .env
  chmod 600 .env
fi
. ./.env

if [ ! -f backend/.env ]; then
  cp backend/.env.example backend/.env
  sed -i 's|^# *DB_|DB_|' backend/.env
  set_env() { if grep -q "^$1=" backend/.env; then sed -i "s|^$1=.*|$1=$2|" backend/.env; else echo "$1=$2" >> backend/.env; fi; }
  set_env APP_NAME '"Promotion Builder"'
  set_env APP_ENV production
  set_env APP_DEBUG false
  set_env APP_URL https://sfxdex.com
  set_env APP_TIMEZONE Asia/Seoul
  set_env APP_LOCALE ko
  set_env LOG_LEVEL warning
  set_env DB_CONNECTION mysql
  set_env DB_HOST mysql
  set_env DB_PORT 3306
  set_env DB_DATABASE "$MYSQL_DATABASE"
  set_env DB_USERNAME "$MYSQL_USER"
  set_env DB_PASSWORD "$MYSQL_PASSWORD"
  set_env REDIS_HOST redis
  set_env SESSION_DRIVER redis
  set_env SESSION_SECURE_COOKIE true
  set_env CACHE_STORE redis
  set_env QUEUE_CONNECTION sync
  set_env FILESYSTEM_DISK public
  set_env SANCTUM_STATEFUL_DOMAINS sfxdex.com,www.sfxdex.com
  set_env APPLICATION_RETENTION_DAYS 180
  set_env TRIAL_MODE true
  set_env MAIL_MAILER log
  chmod 600 backend/.env
fi

$DC up -d --build

# storage·bootstrap/cache 는 업로드에서 빠지므로 여기서 만들고, 컨테이너의 www-data 가 쓸 수 있게 해요.
$DC exec -T -u root php sh -c 'mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache && chown -R www-data:www-data storage bootstrap/cache'

grep -q '^APP_KEY=base64' backend/.env || $DC exec -T php php artisan key:generate --force

# 첫 실행 때 MySQL 은 초기화용 임시 서버(네트워크 꺼짐)를 먼저 띄워서, TCP 로 붙는지까지 확인해요.
tries=0
until $DC exec -T mysql mysqladmin ping -h 127.0.0.1 --protocol=tcp --silent >/dev/null 2>&1; do
  tries=$((tries + 1)); [ "$tries" -ge 60 ] && { echo "MySQL 이 3분 안에 준비되지 않았어요"; exit 1; }
  echo "MySQL 준비 기다리는 중..."; sleep 3
done

$DC exec -T php php artisan migrate --force
[ -L backend/public/storage ] || $DC exec -T php php artisan storage:link
$DC exec -T php php artisan config:cache
$DC exec -T php php artisan route:cache
# nginx 설정(prod.conf)만 바뀌면 up -d 가 컨테이너를 다시 만들지 않아서 같이 재시작해요.
$DC restart php scheduler nginx
sleep 3
curl -s -o /dev/null -w "앱 응답: %{http_code}\n" http://127.0.0.1:8080/admin/
