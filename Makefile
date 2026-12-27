# 자주 쓰는 명령 모음. 예) make init, make test

init:
	sh scripts/init-env.sh
	docker compose up -d --build
	docker compose exec php sh /var/www/docker/php/init-laravel.sh
	@echo ""
	@echo "관리자 화면: http://localhost:$$(grep APP_PORT .env | cut -d= -f2)/admin/"

up:
	docker compose up -d

down:
	docker compose down

test:
	docker compose exec php php artisan test

# 개발 DB 와 올린 이미지를 모두 지우고 처음 상태로 (최고관리자는 .env 값으로 다시 만들어요). 운영 서버에서는 쓰지 않아요.
fresh:
	docker compose exec php php artisan migrate:fresh --seed
	docker compose exec php rm -rf storage/app/public/uploads storage/app/public/trial
	docker compose exec php php artisan cache:clear

logs:
	docker compose logs -f

shell:
	docker compose exec php bash

build-admin:
	docker compose exec node npm run build

# 코드 컨벤션 (backend/AGENTS.md "코드 컨벤션")
lint:
	docker compose exec php vendor/bin/pint --test

lint-fix:
	docker compose exec php vendor/bin/pint

analyse:
	docker compose exec php vendor/bin/phpstan analyse --memory-limit=1G

# 정적 분석 도구 설치 (처음 한 번)
install-tools:
	docker compose exec php composer require --dev larastan/larastan

# 검수 루프: 스타일 + 정적 분석 + 백엔드 테스트 + 버튼 테스트 + API 연결 + 디자인 + 빌드 (최대 5번)
verify:
	bash scripts/verify.sh

verify-status:
	bash scripts/verify.sh --status

# 5번 실패로 멈춘 뒤, 사람이 원인을 확인하고 실행해요.
verify-reset:
	bash scripts/verify.sh --reset
