# frontend/ 규칙 (Vue 관리자 화면)

이 폴더에서 작업할 때 자동으로 읽혀요. 공통 규칙은 루트의 `AGENTS.md` 를 따라요.

## 프론트엔드가 맡는 일

- 관리자 화면 전체: 로그인, 페이지 목록, 에디터, 미리보기, 신청 목록, 통계
- 백엔드 API 호출과 에러 표시
- 관리자 화면 스타일 (`src/styles/`)

## 프론트엔드가 하지 않는 일

- 공개 프로모션 페이지(`/p/{slug}`)의 마크업, CSS, JS. 이건 `backend/resources/views/`, `backend/public/builder/` 에 있고 백엔드 담당이에요.
- 데이터 검증의 최종 판단. 화면에서 빈 칸 정도는 미리 알려줘도 되지만, 진짜 검증은 서버가 해요. 서버의 422 에러를 그대로 보여줘요.
- 권한 판단. 버튼을 숨기는 건 편의일 뿐이고, 막는 건 서버가 해요.
- 에셋마다 입력 폼 따로 만들기. 폼은 `/api/section-types` 의 `fields` 를 보고 `FieldInput.vue` 가 자동으로 그려요. 새 입력 타입이 필요할 때만 `FieldInput.vue` 에 타입을 추가하고, 백엔드 `SectionType::rules()` 에도 같은 타입 검증을 추가해 달라고 백엔드 쪽에 요청해요.

## 디자인 시스템 (필수)

화면을 만들거나 고칠 때는 `DESIGN.md` 를 따르고, `admin-design-system` 스킬의 체크리스트를 확인해요.
색, 글자 크기는 `src/styles/tokens.css` 의 토큰만 쓰고, 공통 컴포넌트(`src/components/ui/`)를 먼저 써요.
`scripts/check-design-tokens.mjs` 가 검수에서 규칙 위반을 잡아요.

## 응답과 문구 규칙 (필수)

서버 응답은 HTTP 상태 그대로 + body `{ code, message, data, errors }` 예요. (`backend/AGENTS.md` "응답 규칙")

- `src/api.js` 가 성공 응답을 풀어줘요: `const { data, message, code } = await api.put(...)`
- 성공 알림은 서버가 준 `message` 를 그대로 보여줘요: `toast.success(message)`
- 실패 알림은 `errorMessage(e)`, 입력칸 에러는 `validationErrors(e)`, 분기는 `errorCode(e)` 를 써요. 문구 비교(`message === '...'`)로 분기하지 않아요.
- 서버를 거치지 않는 문구(네트워크 끊김, 링크 복사 같은 브라우저 동작)만 `src/messages.js` 에 둬요.
- 화면 코드에 `toast.success('저장했어요.')` 처럼 결과/에러 문구를 직접 쓰지 않아요. `tests/ResponseRules.spec.js` 가 잡아요.
- 버튼 이름, 제목, 빈 화면 안내 같은 화면 글자는 이 규칙 대상이 아니에요. (`DESIGN.md` 의 UX 문구 규칙을 따라요)
- 주석은 헷갈리는 곳에만 최대 2줄. 먼저 함수 이름으로 풀어요. `tests/CommentRules.spec.js` 가 잡아요. (루트 `AGENTS.md` "주석 규칙")
- 화면 글자는 정중한 표현(합니다, 해 주세요)으로 써요. 해요체는 `tests/ToneRules.spec.js` 가 잡아요. (루트 `AGENTS.md` "문구 톤앤매너")
- **법적 문구(약관, 개인정보 동의, 수집 항목, 보관 기간 등)는 화면 글자라도 직접 쓰지 않아요.** 서버(`lang/ko/legal.php`)에서 API 로 받아서 보여줘요. 템플릿까지 `tests/LegalTextRules.spec.js` 가 검사해요. (루트 `AGENTS.md` "법적 문구 규칙")

## 폴더별 역할

| 위치 | 넣는 것 |
|---|---|
| `src/api.js` | axios 설정 (쿠키, XSRF 토큰), 응답 풀기, 에러 꺼내는 함수 |
| `src/messages.js` | 서버를 거치지 않는 프론트 문구 (한 곳) |
| `src/auth.js` | 로그인 상태 |
| `src/router.js` | 화면 주소와 로그인 확인 |
| `src/views/` | 화면 하나당 파일 하나 |
| `src/components/` | 여러 화면에서 쓰는 조각 (입력 폼 등) |
| `src/components/ui/` | 디자인 시스템 공통 컴포넌트 (PageHeader, StatCard, LineChart 등) |
| `src/styles/` | 토큰, 기본, 레이아웃, 컴포넌트 CSS |
| `src/format.js` | 숫자, 날짜, 전화번호, 유입 경로 표시 규칙 |
| `src/toast.js` | 결과 알림 (`alert()` 대신) |

## 코드 규칙

- `<script setup>` + Composition API 로 써요. 상태가 여러 화면에서 필요해지기 전까지는 Pinia 같은 상태 관리 라이브러리를 넣지 않아요.
- API 는 항상 `src/api.js` 의 `api` 로 호출해요. `fetch` 나 새 axios 인스턴스를 만들지 않아요. (쿠키와 XSRF 토큰 설정이 빠져서 로그인이 안 돼요)
- 주소는 `/api/...`, `/auth/...` 처럼 같은 도메인 경로로 써요. `http://localhost:8080` 같은 주소를 코드에 넣지 않아요.
- 검증 에러는 `validationErrors(e)` 로 꺼내서 해당 입력창 아래에 보여주고, 그 외 에러는 `errorMessage(e)` 로 알려줘요.
- 지우기, 발행 취소처럼 되돌리기 어려운 동작은 `confirm()` 으로 한 번 더 물어봐요.
- 서버에서 받은 객체를 폼에서 바로 고치지 않고 복사본(`clone`)으로 편집한 뒤 저장해요.
- 비밀 값(API 키 등)을 프론트 코드나 `.env` 의 `VITE_` 변수에 넣지 않아요. `VITE_` 변수는 브라우저에 그대로 노출돼요.

## 버튼 테스트 (필수)

- 화면에 있는 **모든 버튼**은 `tests/*.spec.js` 에 테스트가 있어야 해요. 새 버튼을 만들면 테스트도 같이 만들어요.
- 테스트는 API 를 가짜(`vi.mock('../src/api')`)로 바꾸고, 버튼을 눌렀을 때
  1. 맞는 주소와 값으로 API 를 부르는지
  2. 화면이 바뀌는지 (목록 갱신, 클래스 변경, 이동 등)
  를 확인해요. 예시는 `tests/PageEditView.spec.js` 의 PC/모바일 버튼 테스트를 보세요.
- 가짜 API 라서 주소를 틀려도 테스트는 통과할 수 있어요. 그래서 `scripts/check-api-contract.mjs` 가 실제 백엔드 라우트와 주소를 한 번 더 맞춰봐요.
- 버튼은 화면에 보이는 글자(`button(wrapper, '발행하기')`)나 `title` 속성으로 찾아요. 아이콘만 있는 버튼에는 꼭 `title` 을 붙여요.

## 실행과 빌드

```bash
docker compose logs -f node            # 개발 서버 로그
docker compose exec node npm run build # 빌드 확인
docker compose exec node npm test      # 버튼 테스트
```

- 관리자 화면 주소는 `http://localhost:{APP_PORT}/admin/` 이에요. nginx 가 Vite 개발 서버로 넘겨줘요.
- 작업을 끝내기 전에 `npm run build` 가 에러 없이 끝나는지 확인해요.
