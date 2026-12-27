# 프로모션 빌더 (웹빌더)

자영업자가 개발자 없이 한 장짜리 프로모션 페이지를 섹션(에셋) 단위로 조립하고,
SNS 광고별 방문 수와 신청(이름, 전화번호)을 확인할 수 있는 도구예요.

- 관리자: 섹션 추가, 순서 변경, 내용 수정, 미리보기(모바일/PC), 발행
- 공개 페이지: `/p/{주소}` 로 공개, 방문 기록, 신청 폼
- 통계: 유입 경로(utm_source)별 방문, 순방문자, 신청, 전환율

## 기술 스택

| 영역 | 사용 |
|---|---|
| 백엔드 | PHP 8.5, Laravel (API), Sanctum (쿠키 세션 로그인) |
| DB | MySQL 8 |
| 세션/캐시/큐 | Redis |
| 관리자 화면 | Vue 3 + Vite + vue-router + axios |
| 공개 페이지 | Blade + CSS + jQuery |
| 인프라 | Docker, docker-compose, Nginx, php-fpm |

## 처음 실행

```bash
cd ~/Workspaces/builder
make init
```

`make init` 이 하는 일

1. `.env.example` 을 복사해서 `.env` 만들기 (포트 설정, DB 비밀번호는 랜덤 생성)
2. 컨테이너 빌드, 실행 (nginx, php, scheduler, mysql, redis, mailpit, node)
3. php 컨테이너 안에서 Laravel 기본 뼈대 설치 (`composer create-project`)
   - 이 저장소에 이미 있는 파일(우리가 만든 코드)은 덮어쓰지 않아요
4. Sanctum 설치, `.env` 생성, 마이그레이션, 시더 실행

끝나면 <http://localhost:8080/admin/> 에 접속해요.

- 최고관리자 만들기: `docker compose exec php php artisan builder:create-admin --with-sample` (비밀번호는 화면에 안 보이게 입력, 파일에 남지 않아요)
- 체험판: `backend/.env` 에 `TRIAL_MODE=true` 면 로그인 화면에 "체험판 사용하기"가 나와요. 1시간 뒤 자동 삭제 (docs/policies/05-trial-mode.md)
- 일반 회원 (`TRIAL_MODE=false` 일 때): 로그인 화면의 "회원가입" (인증 코드 메일은 개발 중에는 <http://localhost:8025> Mailpit 에서 확인)
- 예시 페이지: <http://localhost:8080/p/sample-event>

## 자주 쓰는 명령

```bash
make up          # 실행
make down        # 중지
make test        # 백엔드 테스트만 (php artisan test)
make verify      # 검수: 코드 스타일 + 정적 분석 + 백엔드 테스트 + 버튼 테스트 + API 연결 + 디자인 + 빌드 (최대 5번)
make lint-fix    # 코드 스타일 자동 정리 (Laravel Pint)
make analyse     # 정적 분석 (Larastan level 5, 처음 한 번 make install-tools)
make verify-status  # 검수 기록 보기
make verify-reset   # 5번 실패로 멈춘 뒤 사람이 확인하고 초기화
make fresh       # DB 초기화 후 시더 다시 실행
make shell       # php 컨테이너 접속
make logs        # 로그 보기
```

## 포트

`.env` 에서 바꿀 수 있어요. 바꾼 뒤에는 `docker compose up -d` 로 다시 띄우고,
`backend/.env` 의 `APP_URL`, `SANCTUM_STATEFUL_DOMAINS` 포트도 같이 맞춰 주세요.

| 이름 | 기본값 | 용도 |
|---|---|---|
| APP_PORT | 8080 | 브라우저 접속 (nginx) |
| MYSQL_PORT | 33061 | 맥에서 DB 툴로 접속할 때 |
| REDIS_PORT | 63791 | 맥에서 Redis 툴로 접속할 때 |

Vite 개발 서버(5173)는 컨테이너 안에서만 쓰고 맥 포트를 열지 않아요.

## 요청 흐름

```
브라우저
  │
nginx (:8080)
  ├─ /admin/*            → node 컨테이너 (Vite 개발 서버, Vue 관리자 화면)
  ├─ /api/*, /auth/*,
  │  /sanctum/*          → php-fpm (Laravel API)  → MySQL, Redis
  ├─ /p/{slug}           → php-fpm (공개 페이지, HTML 은 Redis 에 캐시)
  ├─ /preview/pages/{id} → php-fpm (관리자 미리보기, 로그인 필요)
  └─ /storage/*          → 업로드 이미지 (nginx 가 바로 응답)
```

## 폴더 구조

```
builder/
├─ docker-compose.yml
├─ Makefile
├─ docker/
│  ├─ nginx/default.conf
│  └─ php/ (Dockerfile, php.ini, init-laravel.sh)
├─ backend/                         ← Laravel
│  ├─ app/Builder/                  ← 웹빌더 핵심 (직접 설계한 부분)
│  │  ├─ SectionTypes/              ← 에셋 정의 (SectionType 상속)
│  │  ├─ SectionTypeRegistry.php    ← 에셋 목록
│  │  ├─ PageRenderer.php           ← 섹션 JSON → HTML, 발행 스냅샷
│  │  └─ ViewHelper.php             ← 색상 밝기, 안전한 링크, 유튜브 주소
│  ├─ app/Http/Controllers/         ← API, 공개 페이지, 미리보기
│  ├─ app/Services/PageStatsService.php ← 통계 계산
│  ├─ config/builder.php            ← 에셋 등록, 캐시 시간, 보관 기간
│  ├─ resources/views/sections/     ← 에셋 마크업 (Blade)
│  ├─ public/builder/               ← 공개 페이지 CSS, JS(jQuery)
│  └─ tests/                        ← PHPUnit
└─ frontend/                        ← Vue 관리자
   └─ src/
      ├─ components/FieldInput.vue  ← 에셋 입력 항목을 보고 입력창 자동 생성
      ├─ components/SectionForm.vue
      └─ views/ (로그인, 목록, 에디터, 신청, 통계)
```

## 관리자 디자인 시스템

관리자 화면은 하나의 디자인 시스템으로 만들어요. 자세한 규칙은 [`frontend/DESIGN.md`](frontend/DESIGN.md).

| 층 | 위치 | 역할 |
|---|---|---|
| 토큰 | `frontend/src/styles/tokens.css` | 색, 글자, 간격, 모서리, 그림자 값의 유일한 출처 |
| 공통 스타일 | `frontend/src/styles/` | 버튼, 카드, 표, 배지, 입력, 레이아웃 |
| 공통 컴포넌트 | `frontend/src/components/ui/` | PageHeader, StatCard, LineChart, StatusBadge, EmptyState, AppIcon, Toast |
| 표시 규칙 | `frontend/src/format.js` | 숫자, 날짜, 전화번호, 유입 경로 |
| 문서 | `frontend/DESIGN.md` | 톤앤매너, 사용 규칙, UX 라이팅 |
| AI 작업 절차 | `.claude/skills/admin-design-system/` | AI 가 UI 작업할 때 따르는 체크리스트 |
| 자동 검사 | `frontend/scripts/check-design-tokens.mjs` | 토큰 밖 색/글자 크기, 이모지 사용을 검수에서 차단 |

## 새 에셋(섹션 타입) 추가하는 법

1. `backend/app/Builder/SectionTypes/` 에 `SectionType` 을 상속한 클래스 만들기
   - `key()`, `label()`, `fields()`, `defaultContent()` 채우기
2. `backend/resources/views/sections/{key}.blade.php` 마크업 만들기
3. `backend/config/builder.php` 의 `section_types` 에 클래스 추가

관리자 화면의 입력 폼은 `fields()` 를 보고 자동으로 만들어져서 Vue 코드는 고치지 않아도 돼요.
검증 규칙도 `fields()` 에서 자동으로 만들어져요. (`SectionType::rules()`)

## 주요 설계 결정

| 결정 | 이유 |
|---|---|
| 로그인은 Sanctum 쿠키 세션 | 관리자와 API 가 같은 도메인이라 토큰보다 단순하고, HttpOnly 쿠키라 JS 로 탈취하기 어려움 |
| 세션/캐시/큐는 Redis | 웹 서버를 여러 대로 늘려도 로그인이 유지되고 캐시가 공유됨 |
| 발행 시 스냅샷 저장 | 발행 후 수정해도 다시 발행하기 전까지 공개 페이지가 바뀌지 않음 |
| 공개 페이지 HTML 캐시 | 광고로 트래픽이 몰려도 매번 렌더링하지 않음. 발행/수정 시 캐시 삭제 |
| 기간 확인은 캐시 밖에서 | 시작/종료는 시간에 따라 바뀌기 때문 |
| 업로드 파일명 랜덤 | 이미지를 바꾸면 주소가 바뀌어서 예전 이미지가 캐시로 보이는 문제 없음 |
| 전화번호 암호화 + 해시 | 개인정보는 암호화 저장, 중복 신청 확인은 해시로 비교 |
| 신청 정보 자동 삭제 | `model:prune` 이 보관 기간(기본 180일) 지난 신청을 매일 삭제 |
| 링크, 배경 이미지 주소 검사 | `javascript:` 링크나 CSS 깨뜨리는 주소가 공개 페이지에 나가지 않게 |
| HTTP 상태는 그대로, body 만 통일 | 모니터링, 로드밸런서, 검색엔진은 HTTP 상태로 판단해요. 프론트는 `code` 로 분기해서 문구를 바꿔도 깨지지 않음 |
| 코드 컨벤션은 도구로 강제 | Pint(PSR-12 + Laravel, strict_types)와 Larastan level 5 를 검수에 넣어서, 사람도 AI 도 같은 스타일과 타입 규칙을 지켜요 |
| 응답 필드는 Resource 로 명시 | 모델을 그대로 내보내면 새 컬럼이 실수로 나갈 수 있어서, 내보낼 필드를 Resource 에 적어요 |
| 결과 코드, 문구는 한 곳에서 | `ResultCode` enum 과 `lang/ko` 에만 있고, 컨트롤러에 상태 숫자나 문구를 직접 쓰면 테스트가 실패 |

## API

### 응답 모양 (모든 API 공통)

HTTP 상태는 실제 상태 그대로 쓰고, body 는 항상 같은 모양이에요.

```json
HTTP 201
{ "code": "PAGE_CREATED", "message": "페이지를 만들었어요.", "data": { "id": 3, "...": "..." }, "errors": null }

HTTP 422
{ "code": "VALIDATION_FAILED", "message": "입력한 내용을 다시 확인해 주세요.", "data": null,
  "errors": { "slug": ["이미 사용 중인 주소예요."] } }
```

- `code`: 결과 코드 (`backend/app/Enums/ResultCode.php`). 프론트는 이 값으로 분기해요.
- `message`: 화면에 보여줄 문구 (`backend/lang/ko/results.php`)
- 목록을 페이지로 나누면 `data` 는 `{ items, pagination }`
- 예외: 신청 CSV 다운로드는 파일 응답

### 주소

| 메서드 | 주소 | 설명 |
|---|---|---|
| POST | /auth/login | 로그인 (먼저 GET /sanctum/csrf-cookie) |
| GET, POST | /auth/trial, /auth/trial/start | 체험판 정보, 체험판 시작 (docs/policies/05-trial-mode.md) |
| GET | /auth/register/agreements | 회원가입 동의 항목 (docs/policies/01-signup.md) |
| POST | /auth/register, /auth/register/resend, /auth/register/verify | 회원가입: 정보 접수와 코드 발송, 코드 다시 받기, 코드 확인 |
| POST | /auth/password/forgot, /auth/password/reset | 비밀번호 찾기: 코드 발송, 코드와 새 비밀번호로 변경 (docs/policies/03-password.md) |
| POST | /auth/logout | 로그아웃 |
| GET | /api/me | 내 정보 |
| PUT | /api/me/password | 로그인한 상태에서 비밀번호 변경 |
| GET | /api/dashboard?days=14 | 대시보드 (KPI, 지난 기간 대비 증감, 추이, 상위 페이지, 최근 신청은 가려서) |
| GET | /api/section-types | 에셋 목록과 입력 항목 |
| GET, POST | /api/uploads | 이미지 보관함 목록, 이미지 업로드 |
| GET | /api/builder-options | 화면에서 고르는 목록 (글꼴, 시작 구성, 신청 상태) |
| GET, POST | /api/pages | 페이지 목록, 만들기 |
| GET, PUT, DELETE | /api/pages/{id} | 페이지 상세, 수정, 삭제 |
| POST | /api/pages/{id}/duplicate | 복사 |
| POST | /api/pages/{id}/publish | 발행 |
| POST | /api/pages/{id}/unpublish | 발행 취소 |
| POST | /api/pages/{id}/preview | 저장 전 미리보기 HTML (화면 상태를 보내면 DB 는 그대로 두고 그려줘요) |
| POST | /api/pages/{id}/sections | 섹션 추가 |
| PUT, DELETE | /api/pages/{id}/sections/{sectionId} | 섹션 수정, 삭제 |
| POST | /api/pages/{id}/sections/{sectionId}/duplicate | 섹션 복제 (바로 아래에) |
| PUT | /api/pages/{id}/sections-order | 섹션 순서 변경 |
| GET | /api/pages/{id}/applications?status=&q= | 신청 목록 (상태로 거르기, 이름·전화번호로 찾기) |
| GET | /api/pages/{id}/applications/export | 신청 CSV |
| PATCH, DELETE | /api/pages/{id}/applications/{applicationId} | 신청 상태·메모 저장, 신청 삭제 |
| GET | /api/pages/{id}/stats?days=14 | 통계 |
| POST | /api/public/visits | 방문 기록 (공개) |
| POST | /api/public/applications | 신청 (공개). 신청 폼의 추가 질문 답변은 `answers[순서]` 로 받아서 질문 이름과 함께 암호화 저장 |

## 광고 링크

관리자 에디터의 페이지 설정에서 SNS별 링크를 복사할 수 있어요.

```
http://localhost:8080/p/sample-event?utm_source=instagram&utm_medium=sns
```

`utm_source` 값이 통계의 유입 경로로 나뉘어 보여요.

## 운영 배포 메모

- 관리자 화면은 `make build-admin` 으로 `frontend/dist` 를 만들고, nginx 가 `/admin` 을 그 폴더에서 바로 주도록 바꾸면 node 컨테이너가 필요 없어요.
- 스케줄러(`php artisan schedule:run`)를 1분마다 돌려야 신청 정보 자동 삭제가 동작해요.
