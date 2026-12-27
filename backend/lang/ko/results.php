<?php

declare(strict_types=1);

/*
| API 결과 문구. 키는 App\Enums\ResultCode 의 값과 같아요.
| 화면에 나가는 성공/실패 문구는 여기에서만 고쳐요.
*/

return [
    // 성공
    'OK' => '요청을 처리했습니다.',
    'CREATED' => '등록했습니다.',
    'UPDATED' => '저장했습니다.',
    'DELETED' => '삭제했습니다.',
    'LOGGED_IN' => '로그인되었습니다.',
    'LOGGED_OUT' => '로그아웃되었습니다.',
    'PAGE_CREATED' => '페이지를 만들었습니다.',
    'PAGE_DUPLICATED' => '페이지를 복사했습니다. 복사본은 초안으로 만들어집니다.',
    'PAGE_DELETED' => '페이지를 삭제했습니다.',
    'PAGE_PUBLISHED' => '발행했습니다. 공개 페이지에 바로 반영됩니다.',
    'PAGE_UNPUBLISHED' => '발행을 취소했습니다. 공개 페이지가 더 이상 보이지 않습니다.',
    'SECTION_CREATED' => '섹션을 추가했습니다.',
    'SECTION_DELETED' => '섹션을 삭제했습니다.',
    'SECTION_DUPLICATED' => '섹션을 복제했습니다. 바로 아래에 추가되었습니다.',
    'SECTIONS_REORDERED' => '순서를 변경했습니다.',
    'FILE_UPLOADED' => '이미지를 올렸습니다.',
    'APPLICATION_RECEIVED' => '신청이 완료되었습니다.',
    'APPLICATION_DELETED' => '신청을 삭제했습니다.',
    'APPLICATION_UPDATED' => '신청 정보를 저장했습니다.',
    'VISIT_RECORDED' => '방문을 기록했습니다.',
    'VISIT_SKIPPED' => '자동 수집 방문은 기록하지 않습니다.',
    'REGISTRATION_CODE_SENT' => ':email 로 인증 코드를 보냈습니다. 메일함을 확인해 주세요.',
    'REGISTRATION_COMPLETED' => '회원가입이 완료되었습니다. 환영합니다.',
    'REGISTRATION_COMPLETED_LOGIN_REQUIRED' => '회원가입이 완료되었습니다. 로그인해 주세요.',
    'PASSWORD_RESET_CODE_SENT' => '가입된 이메일이면 인증 코드를 보냈습니다. 메일함을 확인해 주세요.',
    'PASSWORD_RESET_COMPLETED' => '비밀번호를 변경했습니다. 새 비밀번호로 로그인해 주세요.',
    'PASSWORD_CHANGED' => '비밀번호를 변경했습니다. 다른 기기에서는 다시 로그인해야 합니다.',
    'TRIAL_STARTED' => '체험판을 시작했습니다.',

    // 요청 문제
    'BAD_REQUEST' => '잘못된 요청입니다.',
    'UNAUTHENTICATED' => '로그인이 필요합니다.',
    'FORBIDDEN' => '이 작업을 할 권한이 없습니다.',
    'NOT_FOUND' => '요청한 정보를 찾을 수 없습니다.',
    'METHOD_NOT_ALLOWED' => '지원하지 않는 요청 방식입니다.',
    'PAYLOAD_TOO_LARGE' => '보낸 파일이나 내용이 너무 큽니다.',
    'SESSION_EXPIRED' => '접속이 오래되어 만료되었습니다. 새로고침 후 다시 시도해 주세요.',
    'VALIDATION_FAILED' => '입력한 내용을 다시 확인해 주세요.',
    'TOO_MANY_REQUESTS' => '요청이 너무 많습니다. 잠시 후 다시 시도해 주세요.',
    'LOGIN_FAILED' => '이메일 또는 비밀번호가 올바르지 않습니다.',
    'LOGIN_THROTTLED' => '로그인 시도가 너무 많습니다. :seconds초 후에 다시 시도해 주세요.',
    'PUBLISH_NO_VISIBLE_SECTION' => '보이는 섹션이 하나도 없어서 발행할 수 없습니다.',
    'PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE' => '보이는 섹션이 하나도 없어서 발행할 수 없습니다. 공개 주소에는 이전에 발행한 내용이 그대로 보입니다.',
    'SECTION_ORDER_MISMATCH' => '섹션 목록이 일치하지 않습니다. 새로고침 후 다시 시도해 주세요.',
    'APPLICATION_PERIOD_CLOSED' => '신청 기간이 아닙니다.',
    'DUPLICATE_APPLICATION' => '이미 신청하신 번호입니다.',
    'APPLY_FORM_ALREADY_EXISTS' => '신청 폼은 페이지에 하나만 넣을 수 있습니다.',
    'CURRENT_PASSWORD_MISMATCH' => '현재 비밀번호가 일치하지 않습니다.',
    'TRIAL_EXPIRED' => '체험판 시간이 끝났습니다. 다시 시작해 주세요.',
    'TRIAL_PAGE_LIMIT' => '체험판에서는 페이지를 :max개까지 만들 수 있습니다.',
    'TRIAL_UPLOAD_LIMIT' => '체험판에서는 이미지를 :max장까지 올릴 수 있습니다.',
    'TRIAL_IP_LIMIT' => '같은 곳에서 체험판을 너무 많이 만들었습니다. 잠시 후 다시 시도해 주세요.',
    'TRIAL_FULL' => '지금 체험판 사용자가 많습니다. 잠시 후 다시 시도해 주세요.',
    'VERIFICATION_CODE_INVALID' => '인증 코드가 일치하지 않습니다. :remaining회 더 시도할 수 있습니다.',
    'VERIFICATION_CODE_EXPIRED' => '인증 코드가 만료되었습니다. 코드를 다시 받아 주세요.',
    'VERIFICATION_CODE_LOCKED' => '입력 횟수를 초과하여 이 코드는 사용할 수 없습니다. 코드를 다시 받아 주세요.',
    'VERIFICATION_RESEND_TOO_SOON' => ':seconds초 후에 다시 받을 수 있습니다.',
    'VERIFICATION_SEND_LIMIT' => '코드 요청 횟수를 초과했습니다. 1시간 후에 다시 시도해 주세요.',
    'REGISTRATION_THROTTLED' => '가입 요청이 너무 많습니다. 잠시 후 다시 시도해 주세요.',

    // 서버 문제
    'SERVER_ERROR' => '일시적인 문제가 발생했습니다. 잠시 후 다시 시도해 주세요.',
    'SERVICE_UNAVAILABLE' => '점검 중입니다. 잠시 후 다시 접속해 주세요.',
];
