---
name: add-legal-text
description: 약관, 개인정보 수집·이용 동의, 수집 항목·목적·보관 기간, 파기, 처리 위탁, 동의 거부 안내 같은 법적 문구를 새로 넣거나 바꿀 때 쓰는 순서. "약관 문구", "개인정보 동의", "보관 기간 안내", "동의 항목 추가" 같은 작업에 써요.
---

# 법적 문구 추가·수정하기

규칙 본문은 루트 `AGENTS.md` 의 "법적 문구 규칙"이에요. 법적 문구는 회사 규칙이라 예외가 없어요.

## 순서

1. **정책서부터 확인해요.** `docs/policies/` 에서 해당 기능의 정책서를 열어서, 넣으려는 문구가 정책(수집 항목, 목적, 보관 기간 등)과 맞는지 봐요. 안 맞으면 사용자에게 확인하고 정책서를 먼저 고쳐요.
2. **문구는 `backend/lang/ko/legal.php` 에만 넣어요.** 기능별로 묶어요 (`agreements`, `apply_form`, `applications` …). 회원에게 보이는 문구는 정중한 표현(합니다/해 주세요)으로 써요.
3. **보여주는 곳에서는 키로만 불러요.**
   - Blade: `{{ __('legal.apply_form.consent_label') }}`
   - PHP: `__('legal.…')`
   - Vue: 직접 쓰지 않고 서버 API 로 받아요. 이미 있는 통로를 먼저 써요.
     - 회원가입 동의 항목: `GET /auth/register/agreements`
     - 관리자 화면 안내: `GET /api/builder-options` 의 `notices`
     - 새 통로가 필요하면 `add-api-endpoint` 스킬로 API 를 만들어요.
4. **테스트를 고쳐요.** 문구를 확인하는 테스트는 문자열을 직접 쓰지 말고 `__('legal.…')` 로 비교해요.
5. **`make verify` 를 돌려요.** `LegalTextRulesTest`(백엔드)와 `LegalTextRules.spec.js`(프론트)가 법적 문구가 밖에 있는지 검사해요.

## 하지 않는 것

- Vue 템플릿, `messages.js`, `builder.php` 같은 다른 곳에 법적 문구를 두지 않아요.
- 검사를 피하려고 말을 바꿔 쓰지 않아요 (예: "개인 정보", "약 관").
- 검사 목록(`LEGAL_PATTERN`)에서 말을 빼지 않아요. 바꿔야 하면 사용자에게 먼저 물어봐요. 두 테스트의 목록은 항상 같게 유지해요.
