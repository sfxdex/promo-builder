---
name: add-api-endpoint
description: 백엔드에 새 API(주소, 컨트롤러 메서드)를 추가하거나 기존 API 의 요청/응답을 바꿀 때 쓰는 순서. "API 만들어줘", "엔드포인트 추가", "응답에 필드 추가", "저장 기능 추가" 같은 작업에 써요.
---

# API 추가하기

규칙 본문은 `backend/AGENTS.md` 의 "코드 컨벤션"과 "응답 규칙"이에요. 이 스킬은 그 규칙대로 API 하나를 끝까지 만드는 순서예요.
예시는 실제 코드 `POST /api/pages/{page}/preview` (PageController::preview) 를 보면 돼요.

## 순서

1. **계약 먼저 적기**
   - 메서드, 주소, 요청 값, 응답 `data` 모양, 실패할 때의 결과 코드
   - 주소는 복수 kebab-case (`/pages/{page}/sections-order`), 프론트가 바뀌면 frontend 쪽에 이 계약을 그대로 넘겨요.

2. **DB 가 바뀌면 새 마이그레이션** (`database/migrations/YYYY_MM_DD_000001_...php`)
   - 기존 마이그레이션은 고치지 않아요. 컬럼은 snake_case, 외래키 `단수_id`, 시각 `_at`, 참거짓 `is_`
   - 모델 `$fillable`, `casts()` 에도 추가

3. **FormRequest** (`app/Http/Requests/동사+대상+Request.php`)
   - `authorize()` 는 `true` (주인 확인은 컨트롤러의 Gate)
   - 검증 문구는 `messages()` 에 쓰지 않고, 항목별 문구가 필요하면 `lang/ko/validation.php` 의 `custom` 에

4. **Resource** (`app/Http/Resources/모델+Resource.php`)
   - 모델을 내보내면 Resource 로 감싸요. 화면에서 쓰는 필드만, 비밀/내부 값(해시, 스냅샷, user_id)은 빼요
   - 관계는 `whenLoaded()`, 개수는 `whenCounted()`
   - 새 컬럼을 응답에 넣고 싶으면 Resource 에 한 줄 추가

5. **컨트롤러 메서드**
   ```php
   public function preview(PreviewPageRequest $request, Page $page, PageRenderer $renderer): JsonResponse
   {
       Gate::authorize('update', $page);                 // 권한
       $data = $request->validated();                   // 검증된 값만
       // 처리 (길어지면 app/Services 로)
       return ApiResponse::success(['html' => $html]); // 응답
   }
   ```
   - 반환 타입 `JsonResponse` 를 꼭 써요. 실패는 `throw new ApiException(ResultCode::...)`
   - 새 결과 코드가 필요하면 `add-result-code` 스킬

6. **라우트** (`routes/api.php`)
   - 관리자 API 는 `auth:sanctum` 그룹, 페이지 하위 리소스는 `scopeBindings()` 안
   - 이름을 꼭 붙여요: `->name('pages.preview')` (점 구분 snake_case)

7. **Feature 테스트** (`tests/Feature/`)
   - 성공 (상태, `code`, `data` 의 값, DB 변화)
   - 검증 실패 422 (`assertJsonValidationErrors`)
   - 로그인 안 함 401, 다른 사람 데이터 403
   - 테스트에서 이 주소를 호출하지 않으면 `RouteCoverageTest` 가 실패해요

8. **문서**: README 의 API 표에 한 줄 추가

9. **확인**: `make verify`
   - Pint 가 스타일, Larastan 이 타입, 테스트가 동작과 응답 규칙을 확인해요.

## 하지 않는 것

- 컨트롤러에서 `response()->json()`, 모델을 그대로 `ApiResponse::success($page)`
- 검증 없이 `$request->all()` 로 저장
- 라우트 이름 없이 추가
