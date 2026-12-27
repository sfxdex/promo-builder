#!/bin/sh
# Laravel 기본 뼈대를 설치하고, 이 저장소에 이미 있는 파일(우리가 만든 코드)은 덮어쓰지 않아요.
set -e

APP_DIR=/var/www/backend
SKELETON=/tmp/laravel-skeleton

if [ ! -f "$APP_DIR/artisan" ]; then
    echo "==> Laravel 기본 뼈대 설치"
    rm -rf "$SKELETON"
    composer create-project laravel/laravel "$SKELETON" --no-interaction --prefer-dist --no-scripts --no-install

    # 기본 예제 테스트는 '/' 가 200 이라고 가정해서 우리 구조와 맞지 않으니 빼요.
    rm -f "$SKELETON/tests/Feature/ExampleTest.php" "$SKELETON/tests/Unit/ExampleTest.php"

    cd "$SKELETON"
    find . -type f | while read -r file; do
        if [ ! -e "$APP_DIR/$file" ]; then
            mkdir -p "$APP_DIR/$(dirname "$file")"
            cp "$file" "$APP_DIR/$file"
        fi
    done
    cd "$APP_DIR"
fi

cd "$APP_DIR"

# 시간대를 한국 시간으로 (예약 시작/종료 시간 계산용)
sed -i "s/'timezone' => .*/'timezone' => 'Asia\/Seoul',/" config/app.php
# 응답 문구(lang/ko)를 기본으로 쓰도록
sed -i "s/env('APP_LOCALE', 'en')/env('APP_LOCALE', 'ko')/" config/app.php

echo "==> 패키지 설치"
composer install --no-interaction
if ! grep -q '"laravel/sanctum"' composer.json; then
    composer require laravel/sanctum --no-interaction
fi

if [ ! -f config/sanctum.php ]; then
    php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" --no-interaction
fi

if [ ! -f .env ]; then
    echo "==> .env 생성"
    cp .env.docker .env
    sed -i "s/^DB_DATABASE=.*/DB_DATABASE=${MYSQL_DATABASE}/" .env
    sed -i "s/^DB_USERNAME=.*/DB_USERNAME=${MYSQL_USER}/" .env
    sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=${MYSQL_PASSWORD}/" .env
    sed -i "s#^APP_URL=.*#APP_URL=http://localhost:${APP_PORT}#" .env
    sed -i "s/^SANCTUM_STATEFUL_DOMAINS=.*/SANCTUM_STATEFUL_DOMAINS=localhost:${APP_PORT},127.0.0.1:${APP_PORT}/" .env
    php artisan key:generate --no-interaction
fi

echo "==> MySQL 준비 기다리는 중"
i=0
until php -r "new PDO('mysql:host=mysql;dbname=${MYSQL_DATABASE}', '${MYSQL_USER}', '${MYSQL_PASSWORD}');" 2>/dev/null; do
    i=$((i+1))
    if [ "$i" -gt 30 ]; then echo "MySQL 연결 실패"; exit 1; fi
    sleep 2
done

# php-fpm(www-data)이 로그, 캐시 파일을 쓸 수 있게 (로컬 개발용)
chmod -R a+rwX storage bootstrap/cache
# nginx 가 공개 페이지 CSS/JS 를 읽을 수 있게
chmod -R a+rX public

php artisan migrate --force
# .env 의 ADMIN_EMAIL, ADMIN_PASSWORD 가 있으면 최고관리자를 만들어요. 이미 있으면 그대로 둬요.
php artisan db:seed --force
php artisan storage:link || true

echo "==> 완료"
echo "최고관리자: backend/.env 의 ADMIN_EMAIL, ADMIN_PASSWORD 로 만들어요. (비어 있으면 builder:create-admin 으로 직접 만들 수 있어요)"
