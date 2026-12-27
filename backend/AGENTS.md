# backend/ 규칙 (Laravel)

이 폴더에서 작업할 때 자동으로 읽혀요. 공통 규칙은 루트의 `AGENTS.md` 를 따라요.

## 백엔드가 맡는 일

- 관리자 API (`routes/api.php` 의 `auth:sanctum` 그룹): 페이지, 섹션, 업로드, 신청 목록, 통계
- 공개 API (`/api/public/*`): 방문 기록, 신청 접수
- 로그인/로그아웃 (`routes/web.php`, Sanctum 쿠키 세션)
- 공개 페이지와 미리보기 HTML (Blade, `resources/views/`, `public/builder/`)
- 에셋 정의 (`app/Builder/SectionTypes/`), 렌더링 (`app/Builder/PageRenderer.php`)
- DB 스키마, 마이그레이션, 시더, 팩토리
- 테스트 (`tests/`)

## 백엔드가 하지 않는 일

- 관리자 화면(Vue) 코드 수정. 화면에 필요한 값이 있으면 API 응답에 넣고, 바뀐 응답 모양을 `frontend` 쪽에 알려줘요.
- 관리자 입력 폼 모양 결정. 폼은 에셋의 `fields()` 에서 자동으로 만들어져요.

## 폴더별 역할

| 위치 | 넣는 것 |
|---|---|
| `app/Http/Controllers/Api/` | 관리자 API, 공개 API 컨트롤러 |
| `app/Http/Controllers/` | 웹 라우트 (로그인, 공개 페이지, 미리보기) |
| `app/Http/Requests/` | 입력 검증 (FormRequest) |
| `app/Policies/` | 권한 (내 페이지인지) |
| `app/Services/` | 여러 쿼리를 묶는 계산 (통계 등) |
| `app/Builder/` | 웹빌더 핵심: 에셋, 렌더러, 뷰 도우미 |
| `config/builder.php` | 에셋 등록, 캐시 시간, 보관 기간 |

## 코드 규칙

- 컨트롤러 메서드는 "검증 → 권한 확인 → 처리 → 응답" 순서로 짧게 써요. 길어지면 Service 로 빼요.
- 검증은 FormRequest 또는 `$request->validate()` 로 하고, 문구는 `lang/ko/validation.php` 에 한국어로 둬요.
- 페이지에 딸린 데이터는 항상 `Gate::authorize('view'|'update'|'delete', $page)` 로 주인인지 확인해요.
- 페이지 하위 리소스(섹션, 신청) 라우트는 `scopeBindings()` 안에 둬서 다른 페이지 데이터를 못 건드리게 해요.
- 응답은 아래 "응답 규칙"을 따라요. `data` 안의 모양을 바꾸면 README 의 API 표와 프론트 코드를 같이 맞춰요.
- 공개 페이지 결과에 영향을 주는 변경(발행, 수정, 삭제)은 `Cache::forget(Page::cacheKey($slug))` 를 잊지 않아요.
- 스키마 변경은 새 마이그레이션으로만 해요. 기존 마이그레이션 파일은 고치지 않아요.
- 비밀 값은 `config/*.php` 에서 `env()` 로 읽고, 코드에서는 `config()` 로만 써요.

## 코드 컨벤션 (PHP)

PSR-12 / PER Coding Style 기반의 Laravel 공식 스타일을 따르고, 사람이 맞추지 않고 도구로 맞춰요.

**자동화**

| 도구 | 하는 일 | 명령 |
|---|---|---|
| Laravel Pint (`pint.json`, laravel 프리셋 + strict_types) | 띄어쓰기, 줄바꿈, import 정렬, `declare(strict_types=1)` 자동 교정 | `make lint` (검사) / `make lint-fix` (고치기) |
| Larastan level 5 (`phpstan.neon`) | 없는 메서드/속성 호출, 잘못된 인자·반환 타입 같은 버그 | `make analyse` |
| Claude Code hook (`format-php.sh`) | AI 가 PHP 파일을 쓰면 바로 Pint 로 정렬 (IDE 의 "저장할 때 정렬") | 자동 |

`make verify` 에서 Pint 검사와 Larastan 이 실패하면 검수 실패예요.

**기본 규칙**

- 모든 PHP 파일 맨 위에 `declare(strict_types=1);` (Pint 가 자동으로 넣어요). `"1"` 이 `int` 자리에 들어오면 바로 에러가 나니까, 요청 값이나 `env()` 값은 `(int)` 처럼 명시적으로 바꿔서 넘겨요.
- 주석은 헷갈리는 곳에만 최대 2줄. 먼저 메서드 이름으로 풀어요. (루트 `AGENTS.md` "주석 규칙", `tests/Unit/CommentRulesTest.php` 가 검사)
- 메서드의 파라미터와 반환 타입을 항상 써요. 배열 모양이 중요하면 PHPDoc 으로 적어요 (`@param array<int, array{...}>`).
- 의존성 주입은 생성자 프로퍼티 승격으로: `public function __construct(private readonly PageRenderer $renderer) {}`
- 의미 있는 숫자는 상수로 (`private const MAX_ATTEMPTS = 5;`). HTTP 상태 숫자는 `ResultCode` 에만 (응답 규칙).

**이름 짓기**

| 대상 | 규칙 | 이 프로젝트 예시 |
|---|---|---|
| 모델 | 단수, PascalCase | `Page`, `PageVisit` |
| 컨트롤러 | 단수 + `Controller` | `PageController`, `PublicVisitController` |
| FormRequest | 동사 + 대상 + `Request` | `StorePageRequest`, `PreviewPageRequest` |
| API Resource | 모델 + `Resource` | `PageResource`, `ApplicationResource` |
| 테이블 | 복수, snake_case | `pages`, `page_visits` |
| 컬럼 | snake_case. 외래키 `단수_id`, 시각 `_at`, 참거짓 `is_` | `page_id`, `published_at`, `is_visible` |
| 메서드 | camelCase, 동사로 시작 | `renderPreview()`, `hashPhone()` |
| 변수, 프로퍼티 | camelCase (DB 컬럼 접근만 snake_case) | `$pageIds`, `$page->published_at` |
| 상수, enum case | UPPER_SNAKE_CASE | `STATUS_PUBLISHED`, `ResultCode::PAGE_PUBLISHED` |
| 라우트 주소 | 복수, kebab-case | `/section-types`, `/pages/{page}/sections-order` |
| 라우트 이름 | 점(.) 구분, snake_case | `pages.preview`, `section_types.index` |
| Blade 파일 | snake_case | `sections/main_banner.blade.php` |
| config 파일, 키 | snake_case | `config/builder.php`, `page_cache_seconds` |
| 테스트 메서드 | `test_` + 한국어 "무엇을 하면 어떻게 된다". 영어 단어는 소문자로 (Pint 가 대문자를 `jso_n` 처럼 쪼개요) | `test_초안_페이지는_404`, `test_csv_로_내려받는다` |

**구조**

- 컨트롤러는 HTTP 받기와 응답만: 검증(FormRequest) → 권한(`Gate::authorize`) → 처리(모델 또는 Service) → 응답(`ApiResponse` + Resource)
- API 응답의 `data` 에 모델을 그대로 넣지 않고, 내보낼 필드를 정한 Resource 로 감싸요. (`app/Http/Resources`) 새 컬럼이 생겨도 Resource 에 적기 전에는 밖으로 나가지 않아요.
- 여러 쿼리를 묶는 계산은 `app/Services` 로 빼요. Action 클래스, Pipeline, Repository 패턴은 쓰지 않아요. 이 프로젝트 규모에서는 Service 로 충분하고, 3년차가 읽기 쉬운 구조가 우선이에요. (루트 `AGENTS.md` "코드 수준")
- Eloquent 관계 메서드에는 반환 타입을 써요 (`: HasMany`).

새 API 를 만들 때는 `.claude/skills/add-api-endpoint` 순서를 따라요.

## 응답 규칙 (모든 API 공통)

HTTP 상태는 실제 상태 그대로 쓰고, body 모양만 통일해요. 공개 API(`/api/public/*`)와 로그인(`/auth/*`)도 같아요.

```json
HTTP 404
{ "code": "NOT_FOUND", "message": "요청한 정보를 찾을 수 없어요.", "data": null, "errors": null }
```

| 키 | 내용 |
|---|---|
| `code` | 결과 코드 (`App\Enums\ResultCode`). 프론트는 이 값으로 분기해요 |
| `message` | 화면에 보여줄 문구 (`lang/ko/results.php`) |
| `data` | 결과. 목록을 페이지로 나누면 `{ items, pagination }` |
| `errors` | 입력칸별 에러 `{ "phone": ["..."] }`. 없으면 `null` |

**한 곳에서만 정하는 것**

| 무엇 | 어디 |
|---|---|
| 결과 코드와 HTTP 상태 | `app/Enums/ResultCode.php` (`status()`) |
| 결과/에러 문구 | `lang/ko/results.php` (키 = ResultCode 값) |
| 입력값 검증 문구 | `lang/ko/validation.php` (항목별 문구는 `custom`) |
| 그 밖의 서버 문구 (공개 페이지 안내, CSV 머리글, page.js 문구) | `lang/ko/builder.php` |
| JSON 응답 만들기 | `app/Http/Responses/ApiResponse.php` |
| 예외 → 응답 변환 | `app/Exceptions/ApiExceptionRenderer.php` (`bootstrap/app.php` 에 등록) |

**컨트롤러에서 쓰는 법**

```php
return ApiResponse::success($page, ResultCode::PAGE_CREATED);   // 성공 (201)
return ApiResponse::paginated($query->paginate(20));             // 목록
throw new ApiException(ResultCode::PUBLISH_NO_VISIBLE_SECTION);  // 실패 (422)
throw ApiException::forField('phone', ResultCode::DUPLICATE_APPLICATION); // 입력칸 에러로
```

404(모델 없음), 403(권한), 401, 422(검증), 429(요청 제한), 500 은 Laravel 이 던진 예외를 렌더러가 자동으로 같은 모양으로 바꿔요. 직접 잡지 않아요.

**하지 않는 것** (`tests/Unit/ResponseRulesTest.php` 가 검사해서 `make verify` 에서 실패해요)

- `response()->json()`, `response()->noContent()`, `new JsonResponse`, `abort()`
- `404`, `422` 같은 상태 숫자나 `Response::HTTP_*` 를 ResultCode 밖에서 쓰기
- 코드 안 문자열에 한글 문구 쓰기 (`'페이지를 찾을 수 없습니다'`). 문구는 lang 파일로 옮기고 `__()` 나 `ResultCode::...->message()` 로 써요.
  - 예외: 에셋 입력 항목 이름 (`app/Builder/SectionTypes/`), Blade 화면, 주석
- FormRequest 의 `messages()`. 검증 문구는 `lang/ko/validation.php` 의 `custom` 에 둬요.

새 결과 코드가 필요하면 `.claude/skills/add-result-code` 순서를 따라요.
- CSV 다운로드처럼 파일을 내려주는 응답만 이 규칙의 예외예요.

## 개인정보

- 사용자에게 보이는 문구(lang, Blade, 에셋 라벨)는 정중한 표현(합니다, 해 주세요)으로 써요. (루트 `AGENTS.md` "문구 톤앤매너", `tests/Unit/ToneRulesTest.php` 가 검사)
- 법적 문구(약관, 동의, 수집 항목·목적·보관 기간 등)는 `lang/ko/legal.php` 에만 둬요. (루트 `AGENTS.md` "법적 문구 규칙", `tests/Unit/LegalTextRulesTest.php` 가 검사)
- 신청 전화번호는 `encrypted` 캐스트로 저장하고, 중복 확인은 `phone_hash` 로 해요.
- 신청 데이터를 `Log` 에 남기지 않아요. 다운로드 같은 행동 기록에는 사용자 id, 페이지 id 만 남겨요.
- 보관 기간이 지난 신청은 `Application::prunable()` 이 지워요. 이 로직을 바꾸면 테스트도 같이 고쳐요.

## 테스트

```bash
docker compose exec php php artisan test
docker compose exec php php artisan test --filter=PageCrudTest
```

- 관리자 API 테스트는 `Sanctum::actingAs($user)` 로 로그인 상태를 만들어요.
- `RouteCoverageTest` 가 `api/`, `auth/`, `p/`, `preview/` 로 시작하는 모든 라우트에 테스트 호출이 있는지 확인해요. 라우트를 추가하고 테스트를 안 쓰면 실패해요.
- CRUD 를 추가하면 최소한 아래를 테스트해요.
  - 성공 (상태 코드, 결과 `code`, DB 저장)
  - 검증 실패 (422, 어느 필드인지)
  - 업무 규칙 실패는 `assertJsonPath('code', ResultCode::...->value)` 로 어떤 결과인지까지 확인
  - 로그인 안 함 (401)
  - 다른 사람 데이터 (403 또는 404)
