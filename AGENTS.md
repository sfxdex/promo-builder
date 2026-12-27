# AGENTS.md

AI 코딩 에이전트(Claude Code, Codex 등)가 이 저장소에서 일할 때 지키는 공통 규칙이에요.
사람 개발자가 읽어도 그대로 통하는 내용만 적어요.

## 프로젝트 한 줄 요약

자영업자가 개발자 없이 한 장짜리 프로모션 페이지를 섹션(에셋) 단위로 조립하고,
SNS 광고별 방문과 신청(이름, 전화번호)을 확인하는 웹빌더예요.
자세한 구조와 설계 이유는 `README.md` 를 먼저 읽어요.

## 폴더와 담당

| 폴더 | 담당 | 규칙 문서 |
|---|---|---|
| `backend/` | 백엔드 (Laravel API, 공개 페이지 Blade, DB) | `backend/CLAUDE.md` |
| `frontend/` | 프론트엔드 (Vue 관리자 화면) | `frontend/CLAUDE.md` |
| `docker/`, `docker-compose.yml`, `Makefile`, `scripts/` | 인프라 | 이 문서 |

한쪽 작업이 다른 쪽 계약(API 응답 모양, 에셋 fields 정의)을 바꾸면, 같은 작업 안에서 양쪽을 다 맞추고 README 의 API 표도 고쳐요.

## 명령은 컨테이너 안에서

맥에는 PHP 가 없어요. PHP, Composer, Artisan 은 항상 컨테이너에서 실행해요.

```bash
docker compose exec php php artisan test          # 테스트 (make test)
docker compose exec php php artisan migrate       # 새 마이그레이션 적용
docker compose exec php composer require 패키지명
docker compose exec node npm run build            # 관리자 화면 빌드
```

## 코드 수준

- 3년차 개발자가 읽고 바로 이해할 수 있는 코드로 써요. 과한 추상화, 디자인 패턴 남용, 한 줄짜리 트릭은 쓰지 않아요.
- 새 개념(인터페이스, 이벤트, 큐 등)을 들이기 전에 지금 구조로 풀 수 있는지 먼저 봐요.
- 주석은 아래 "주석 규칙"을 따라요.
- 기존 파일의 스타일(이름 짓기, 들여쓰기, 컨트롤러 모양)을 따라가요.
- PHP 코드 컨벤션(PSR-12 + Laravel, strict_types, 이름 짓기, Resource)은 `backend/AGENTS.md` 의 "코드 컨벤션"에 있고, Pint 와 Larastan 이 `make verify` 에서 검사해요.
- 프론트(Vue)는 별도 린터 없이 `frontend/CLAUDE.md`, `frontend/DESIGN.md` 규칙과 테스트로 관리해요.

## 주석 규칙

- 먼저 **함수·변수 이름으로 풀어요.** 이름만 봐도 뭘 하는지 알면 주석을 달지 않아요. (예: `ensureCanResend()`, `isSameBrowser`)
- 주석은 **헷갈리는 곳에만**, "무엇"이 아니라 "왜"를 한국어로 적어요. (예: 왜 세션을 비교하는지, 왜 forceFill 을 쓰는지)
- 한 덩어리에 **설명 최대 2줄**. 3줄 이상이 필요하면 요약하거나, 함수로 나누거나, 정책서(`docs/policies`)·AGENTS.md 로 옮겨요.
- 클래스·컨트롤러 위에 "1. 이거 2. 저거" 식으로 메서드를 나열하거나, 코드를 그대로 다시 말하는 주석은 쓰지 않아요.
- `@property`, `@param`, `@return` 같은 타입 표시 줄(Larastan 용)은 줄 수에 세지 않아요.
- 위반하면 `backend/tests/Unit/CommentRulesTest.php`, `frontend/tests/CommentRules.spec.js` 가 실패해요.

## 디자인

- 관리자 화면은 `frontend/DESIGN.md` 의 톤앤매너와 규칙을 따라요. 색과 글자 크기는 `frontend/src/styles/tokens.css` 토큰만 써요.
- 공개 프로모션 페이지(`backend/public/builder/`)는 자영업자가 고르는 디자인이라 이 규칙과 별개예요.

## API 응답 규칙

- HTTP 상태는 실제 상태 그대로, body 는 `{ code, message, data, errors }` 로 통일해요. 자세한 내용은 `backend/AGENTS.md` 의 "응답 규칙".
- 결과/에러 문구, HTTP 상태 코드는 직접 타이핑하지 않아요. 백엔드는 `ResultCode` enum 과 `lang/ko/*.php`, 프론트는 서버가 준 `message` 와 `frontend/src/messages.js` 만 써요.
- 위반하면 `backend/tests/Unit/ResponseRulesTest.php`, `frontend/tests/ResponseRules.spec.js` 가 실패해요.

## 법적 문구 규칙 (회사 규칙, 예외 없음)

약관, 개인정보 수집·이용 동의, 수집 항목·목적·보유(보관) 기간, 파기, 제3자 제공, 처리 위탁, 동의 거부 권리처럼 **법적인 의미가 있는 문구**는 응답 문구와 똑같이 다뤄요.

- 문구는 `backend/lang/ko/legal.php` **한 곳에만** 둬요. PHP, Blade, JS, Vue 어디에도 직접 쓰지 않아요. 다른 lang 파일(`builder.php` 등)에도 두지 않아요.
- 서버 화면(Blade)은 `__('legal.…')` 로, 관리자 화면(Vue)은 서버 API 로 받아서 그대로 보여줘요. 예: 회원가입 동의 항목은 `GET /auth/register/agreements`, 신청 보관 안내는 `GET /api/builder-options` 의 `notices`.
- 문구를 바꾸거나 새로 넣을 때는 `docs/policies/` 의 해당 정책서를 같이 확인하고, 안 맞으면 정책서부터 고쳐요. 절차는 `.claude/skills/add-legal-text/`.
- 위반하면 `backend/tests/Unit/LegalTextRulesTest.php`, `frontend/tests/LegalTextRules.spec.js` 가 실패해요. 두 테스트의 "법적 문구로 보는 말" 목록은 같게 유지해요.
- 입력칸 이름, 버튼, "이메일을 입력해 주세요" 같은 일반 안내는 이 규칙 대상이 아니에요. 다만 그 안에 위 말(약관, 개인정보, 보관 기간 등)이 들어가면 법적 문구로 보고 `legal.php` 로 옮겨요.
- 검사를 피하려고 말을 바꿔 쓰거나(예: "개인 정보"를 띄어 쓰기), 목록에서 말을 빼지 않아요. 목록을 바꿔야 하면 사용자에게 먼저 물어봐요.

## 문구 톤앤매너 (통일 규칙)

- 서비스가 사용자에게 보여주는 모든 문구는 **정중한 표현(합니다, 해 주세요)** 으로 써요. 해요체("저장했어요", "없어요", "할까요?")는 쓰지 않아요.
  - 대상: API 결과·에러 문구(`lang/ko`), 메일, 공개 페이지(Blade), 관리자 화면(Vue 템플릿·스크립트 문자열, `messages.js`), 에셋 입력 폼의 라벨·안내
  - 예: "저장했습니다." / "삭제하시겠습니까?" / "다시 시도해 주세요." / "첫 페이지를 만들어 보세요."
  - 대상이 아닌 것: 코드 주석과 개발 문서(AGENTS.md 등), 예시 페이지 내용(`database/seeders`, 고객이 쓰는 홍보 문구의 예시)
- 위반하면 `backend/tests/Unit/ToneRulesTest.php`, `frontend/tests/ToneRules.spec.js` 가 실패해요. 두 테스트의 말 목록은 같게 유지해요.
- 화면 예시와 세부 규칙은 `frontend/DESIGN.md` 의 "글쓰기 규칙".

## 테스트

- API 를 추가하거나 바꾸면 Feature 테스트를 같이 추가하거나 고쳐요. CRUD 는 생성, 조회, 수정, 삭제, 검증 실패, 다른 사람 데이터 접근 차단까지 테스트해요.
- 작업을 끝냈다고 말하기 전에 `make verify` (= `bash scripts/verify.sh`) 를 돌려서 전부 통과하는지 확인해요.
  - 백엔드 테스트(모든 컨트롤러 기능, 모든 라우트에 테스트가 있는지), 프론트 버튼 테스트(PC/모바일 포함 모든 버튼), API 연결, 프론트 빌드를 한 번에 검사해요.
  - 실패하면 고치고 다시 돌리는데, **최대 5번**이에요. 5번이 넘으면 스크립트가 멈추고, 사람에게 원인을 설명하고 물어봐야 해요.
- 새 API 를 만들면 Feature 테스트를, 새 버튼을 만들면 `frontend/tests/` 에 버튼 테스트를 같이 만들어요. 안 만들면 검수에서 실패해요.
- 테스트는 메모리 SQLite 로 돌아요. MySQL 전용 문법(저장 프로시저 등)을 쓰면 테스트를 어떻게 할지 먼저 사용자와 정해요.
- 테스트 메서드 이름은 한국어로 "무엇을 하면 어떻게 된다" 형태로 지어요.

## 절대 하지 않는 일

아래 작업은 `.claude/hooks/` 의 hook 이 실행 전에 막아요. hook 이 없는 에이전트도 똑같이 지켜요.

1. **실제 데이터 삭제 금지**
   - `DROP`, `TRUNCATE`, `WHERE` 없는 `DELETE`, `WHERE` 없는 `UPDATE`
   - tinker 등으로 전체 행을 바꾸는 코드: `Model::truncate()`, `DB::table(...)->delete()/update()`, `Model::query()->delete()/update()`
   - `migrate:fresh`, `migrate:reset`, `migrate:refresh`, `migrate:rollback`, `db:wipe`, `make fresh`
   - `docker compose down -v`, `docker volume rm`, `docker system prune`
   - 스키마를 바꿀 때는 기존 마이그레이션을 고치지 않고 새 마이그레이션 파일을 추가해요.
2. **비밀 값은 `.env` 에만**
   - 비밀번호, API 키, 토큰, `APP_KEY` 를 코드, 설정 파일, 문서, 테스트 외 파일, `.env.example`, `.env.docker` 에 평문으로 쓰지 않아요.
   - 코드에서는 `env('KEY')` 를 `config/*.php` 에서만 쓰고, 나머지 코드는 `config('...')` 로 읽어요.
   - 새 비밀 값이 필요하면 `.env.example` 에 키 이름만 빈 값으로 추가하고, 실제 값은 사용자에게 `.env` 에 넣어 달라고 요청해요.
   - `.env` 내용을 출력하거나(`cat`, `grep` 등) 대화에 붙여넣지 않아요. `.env` 는 git 에 올리지 않아요.
3. **안전장치 수정 금지**
   - `.claude/hooks/`, `.claude/settings.json`, `scripts/verify.sh`, `.claude/loop/` 는 사람만 고쳐요.
   - 검수 횟수 초기화(`make verify-reset`)는 사람만 해요.
4. **되돌릴 수 없는 파일, git 작업 금지**
   - `rm -rf`, `git push --force`, `git reset --hard`, `git clean -f`, `git add -f`
5. **개인정보**
   - 신청자 이름과 전화번호를 로그, 테스트 출력, 대화에 남기지 않아요. 전화번호는 `encrypted` 캐스트를 유지해요.

필요한 작업이 위 목록에 걸리면, 멈추고 사용자에게 이유와 실행할 명령을 보여준 뒤 사용자가 직접 실행하게 해요.

## 보안 기본

- 공개 페이지에 출력하는 값은 Blade `{{ }}` 로 이스케이프해요. `{!! !!}` 는 `nl2br(e(...))` 처럼 먼저 이스케이프한 값에만 써요.
- 사용자가 입력한 링크, 이미지 주소, 색을 출력할 때는 `docs/policies/04-content-safety.md` 를 따라요.
- 관리자 API 는 `auth:sanctum` 안에 두고, 페이지 단위 권한은 `Gate::authorize()` (PagePolicy) 로 확인해요.

## 작업 방식

0. 기능을 만들거나 고치기 전에 `docs/policies/` 에서 해당 정책서를 먼저 읽어요. 정책서의 규칙이 코드보다 우선이고, 규칙을 바꿔야 하면 정책서를 먼저 고친 뒤 코드를 바꿔요. (정책서가 없는 기능은 사용자와 정한 뒤 정책서부터 써요)

### 정책서, 스킬, 코드의 역할

| 문서 | 담는 것 | 담지 않는 것 |
|---|---|---|
| 정책서 `docs/policies/` | 서비스 규칙: 무엇을 허용하고 막는지, 왜 그런지, 값이 어디서 관리되는지 | 작업 순서, CSS·마크업 같은 구현 방법 |
| 스킬 `.claude/skills/` | 반복 작업의 순서와 체크리스트 | 규칙 본문. 규칙은 정책서나 AGENTS.md 를 가리키기만 해요 |
| 에셋 클래스·Blade | 에셋 하나의 입력 항목, 안내 문구, 모양 | 여러 에셋이나 페이지 전체에 걸친 규칙 |

- 에셋(섹션 타입)을 하나 추가하는 일에는 정책서를 따로 만들지 않아요. `add-section-asset` 스킬을 따르고, 입력 항목과 안내는 클래스의 `fields()` 가 원본이에요.
- 에셋이 페이지 전체 규칙을 바꾸면(예: 신청폼은 페이지에 하나만) 그 규칙만 정책서에 써요.
- **스킬이 있는 작업은 스킬을 따라요.** 정책서는 스킬의 순서나 체크리스트를 다시 쓰거나 바꾸지 않아요. 정책서에는 그 기능만의 규칙을 쓰고, 작업 방법은 "`○○` 스킬을 따른다"고만 적어요.

### 새 문서(.md)를 만들기 전에

정책서, 스킬, 규칙 문서가 늘어나면 같은 규칙이 여러 곳에 생기고 서로 어긋나요. 그래서 새 .md 파일은 사용자와 정한 뒤에만 만들어요.

1. `docs/policies/`, `.claude/skills/`, AGENTS.md·CLAUDE.md·DESIGN.md 에서 비슷한 내용이 있는지 먼저 찾아요.
2. 비슷한 것이 있거나 있는지 애매하면 만들지 말고 사용자에게 물어봐요. 무엇이 겹치는지와 선택지(기존 문서에 추가 / 새로 만들기 / 문서 없이 코드로)를 같이 보여주고, 사용자와 같이 정해요.
3. 비슷한 것이 없어도 새 파일을 만들 때는 파일 이름과 담을 내용을 먼저 말하고 동의를 받아요.
4. 기존 문서를 고치는 것은 위 역할 표에 맞으면 바로 해도 돼요.
1. 바꿀 범위와 이유를 짧게 정리하고 시작해요.
2. 코드 → 테스트 → 테스트 실행 순서로 진행해요.
3. 끝나면 무엇을 왜 그렇게 바꿨는지 설명해요. 이 프로젝트는 포트폴리오라서, 사용자가 면접에서 설명할 수 있어야 해요.
