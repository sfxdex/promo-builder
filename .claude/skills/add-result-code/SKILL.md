---
name: add-result-code
description: API 에 새 성공/실패 결과(에러 코드, 결과 문구, HTTP 상태)를 추가하거나 기존 문구를 바꿀 때 쓰는 순서. "에러 메시지 추가", "새 에러 코드", "응답 문구 바꾸기", "422 로 막기" 같은 작업에 써요.
---

# 결과 코드 추가하기

응답 규칙은 `backend/AGENTS.md` 의 "응답 규칙"에 있어요. 이 스킬은 그 규칙대로 새 결과를 추가하는 순서예요.
결과 문구와 HTTP 상태는 직접 타이핑하지 않고, 아래 세 곳에서만 정해요.

## 순서

1. **이미 있는 코드로 되는지 먼저 봐요.** `backend/app/Enums/ResultCode.php` 를 열어 보고, `NOT_FOUND`, `FORBIDDEN`, `VALIDATION_FAILED` 처럼 일반 코드로 충분하면 새로 만들지 않아요.
   - 입력값 형식 문제는 새 코드 대신 FormRequest 규칙 + `lang/ko/validation.php` 의 `custom` 문구로 해결해요.

2. **enum 에 case 추가** (`backend/app/Enums/ResultCode.php`)
   - 이름은 대문자 + 밑줄, 무엇이 일어났는지 드러나게: `COUPON_EXPIRED`, `PAGE_ARCHIVED`
   - 성공/요청 문제/서버 문제 구역 중 맞는 곳에 넣어요.

3. **`status()` 에 HTTP 상태 연결**
   - `Response::HTTP_*` 상수를 써요. 숫자를 쓰지 않아요.
   - 성공 2xx (만들면 201, 나머지 200), 입력/업무 규칙 위반 422, 권한 403, 없음 404, 충돌 409
   - `match` 에 빠뜨리면 PHP 가 에러를 내요.

4. **문구 추가** (`backend/lang/ko/results.php`)
   - 키는 enum 값과 똑같이. 사용자가 읽는 말투(해요체)로, 다음에 무엇을 하면 되는지까지.
   - 값이 들어가면 `:seconds` 처럼 쓰고, 던질 때 `['seconds' => 30]` 로 넘겨요.

5. **코드에서 사용**
   ```php
   return ApiResponse::success($data, ResultCode::COUPON_APPLIED);
   throw new ApiException(ResultCode::COUPON_EXPIRED);
   throw ApiException::forField('code', ResultCode::COUPON_EXPIRED); // 입력칸 아래에 보여줄 때
   ```

6. **테스트**
   - 그 결과가 나오는 Feature 테스트에 `->assertJsonPath('code', ResultCode::COUPON_EXPIRED->value)` 를 넣어요.
   - 테스트에서도 문구를 직접 쓰지 않고 `ResultCode::...->message()` 로 비교해요.

7. **프론트**
   - 보통은 할 일 없어요. 화면은 서버가 준 `message` 를 그대로 보여줘요.
   - 이 결과일 때만 화면 동작이 달라지면 `errorCode(e) === 'COUPON_EXPIRED'` 로 분기해요.

8. **확인**: `make verify`
   - `ApiResponseFormatTest` 가 enum 과 문구 파일이 서로 빠짐없이 맞는지,
   - `ResponseRulesTest` 가 숫자 상태 코드나 한글 문구를 직접 썼는지 검사해요.

## 하지 않는 것

- 컨트롤러에서 `response()->json([...], 422)`, `abort(404, '...')`
- 같은 뜻의 코드를 하나 더 만들기 (`NOT_FOUND` 가 있는데 `NO_DATA` 추가)
- 문구를 바꾸려고 enum 이름까지 바꾸기. 문구는 `results.php` 만 고치면 돼요. enum 이름은 프론트가 분기에 쓰는 약속이라 바꾸면 프론트도 같이 고쳐야 해요.
