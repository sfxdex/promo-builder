# CLAUDE.md

공통 규칙은 AGENTS.md 에 있어요. 여기에는 Claude Code 에만 해당하는 내용을 적어요.

@AGENTS.md

## Claude Code 하네스 구성

| 위치 | 역할 |
|---|---|
| `.claude/settings.json` | 권한(읽기 금지 파일, 확인받을 명령)과 hook 등록 |
| `.claude/hooks/block-dangerous-commands.sh` | Bash 실행 전: DB 삭제, WHERE 없는 UPDATE/DELETE, 볼륨 삭제, `rm -rf`, force push, `.env` 출력 차단 |
| `.claude/hooks/block-plaintext-secrets.sh` | 파일 쓰기 전: 비밀번호, API 키 평문 작성 차단 (`.env` 는 허용) |
| `.claude/hooks/protect-guardrails.sh` | 파일 쓰기 전: hook, 설정, 검수 스크립트, 검수 횟수 파일 수정 차단 |
| `.claude/hooks/format-php.sh` | 파일 쓴 뒤: backend PHP 파일을 Pint 로 자동 정렬 (막지는 않음) |
| `scripts/verify.sh` | 검수 7단계 (코드 스타일, 정적 분석, 백엔드 테스트, 버튼 테스트, API 연결, 디자인, 빌드). 시도 횟수를 세고 5번이면 멈춤 |
| `.claude/skills/verify-loop/` | 검수 → 수정 → 재검수 루프 절차 |
| `.claude/agents/qa-verifier.md` | 검수 전용 서브에이전트 (코드 수정 불가) |
| `.claude/skills/add-section-asset/` | 새 에셋(섹션 타입) 추가 절차 |
| `.claude/skills/admin-design-system/` | 관리자 UI 작업 절차와 체크리스트 (규칙 본문은 `frontend/DESIGN.md`) |
| `.claude/skills/add-api-endpoint/` | 새 API 추가 절차 (FormRequest, Resource, ApiResponse, 라우트 이름, 테스트) |
| `.claude/skills/add-result-code/` | 새 결과 코드(에러/성공 문구, HTTP 상태) 추가 절차 (규칙 본문은 `backend/AGENTS.md` "응답 규칙") |
| `.claude/skills/add-legal-text/` | 법적 문구(약관, 개인정보 동의, 보관 기간 등) 추가·수정 절차 (규칙 본문은 `AGENTS.md` "법적 문구 규칙") |
| `backend/tests/Unit/LegalTextRulesTest.php`, `frontend/tests/LegalTextRules.spec.js` | 법적 문구가 `lang/ko/legal.php` 밖에 있으면 실패하는 검사 (make verify 의 백엔드·프론트 테스트에 포함) |
| `backend/tests/Unit/ToneRulesTest.php`, `frontend/tests/ToneRules.spec.js` | 사용자에게 보이는 문구에 해요체가 있으면 실패하는 검사 (정중한 표현 통일, `AGENTS.md` "문구 톤앤매너") |
| `backend/tests/Unit/CommentRulesTest.php`, `frontend/tests/CommentRules.spec.js` | 주석 한 덩어리가 설명 2줄을 넘으면 실패하는 검사 (`AGENTS.md` "주석 규칙") |
| `.claude/agents/backend-developer.md` | 백엔드 역할 서브에이전트 |
| `.claude/agents/frontend-developer.md` | 프론트엔드 역할 서브에이전트 |
| `backend/CLAUDE.md`, `frontend/CLAUDE.md` | 각 폴더에서 작업할 때 자동으로 읽히는 규칙 |

## hook 에 막혔을 때

- 우회하지 않아요. 명령을 쪼개거나, 다른 도구(php, python, mysql 클라이언트 등)로 같은 일을 하려고 하지 않아요.
- 사용자에게 왜 그 작업이 필요한지, 정확히 어떤 명령인지 보여주고 직접 실행해 달라고 해요.
- hook 이 잘못 막는 것 같으면(정상 코드인데 차단) hook 스크립트를 고치자고 제안만 하고, 사용자 확인 없이 hook 을 수정하거나 끄지 않아요.

## 작업 완료 기준 (검수 루프)

- 코드를 바꾼 작업은 `verify-loop` 스킬로 검수를 통과해야 "끝났다"고 말해요.
- 검수는 항상 `qa-verifier` 가 하고, 고치는 건 `backend-developer` / `frontend-developer` 가 해요.
- 최대 5번. 5번 실패하거나 같은 실패가 반복되면 멈추고, 계속 안 고쳐지는 이유를 정리해서 사용자에게 물어봐요.
- 횟수 초기화(`make verify-reset`)는 사용자만 해요.

## 작업 나누기

- 스킬이 있는 작업은 스킬을 따라요. 정책서는 스킬 절차를 다시 정하지 않아요. (AGENTS.md "정책서, 스킬, 코드의 역할")
- 새 정책서·스킬·규칙 문서(.md)는 비슷한 것이 있는지 먼저 찾고, 사용자와 정한 뒤에만 만들어요. (AGENTS.md "새 문서(.md)를 만들기 전에")
- 새 에셋 추가 요청은 `add-section-asset` 스킬 절차를 따라요.
- 관리자 화면 UI 작업은 `admin-design-system` 스킬과 `frontend/DESIGN.md` 를 따라요.
- 새 API 를 만들 때는 `add-api-endpoint` 스킬을 따라요. 코드 컨벤션은 `backend/AGENTS.md` "코드 컨벤션".
- 에러/성공 문구나 HTTP 상태를 새로 쓰거나 바꾸는 작업은 `add-result-code` 스킬을 따라요. 문구와 상태 숫자를 코드에 직접 쓰지 않아요.
- 백엔드와 프론트엔드가 둘 다 바뀌는 큰 작업은 먼저 API 계약(요청, 응답 JSON 모양)을 정하고, `backend-developer` → `frontend-developer` 순서로 나눠서 진행해요.
