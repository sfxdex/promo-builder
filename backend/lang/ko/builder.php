<?php

declare(strict_types=1);

/*
| API 결과 문구(results.php)가 아닌, 서버가 만드는 그 밖의 문구.
| 공개 페이지 안내, CSV 머리글, 공개 페이지 스크립트(page.js)에 넘기는 문구를 모아요.
*/

return [
    'page' => [
        'copy_suffix' => ' (복사본)',
    ],

    'public_page' => [
        'not_started_title' => '이벤트 오픈 전입니다.',
        'not_started_detail' => ':date에 시작합니다.',
        'ended_title' => '이벤트가 종료되었습니다.',
        'ended_detail' => '참여해 주셔서 감사합니다.',
        'date_format' => 'Y년 n월 j일 H:i',
        'sticky_apply_label' => '신청하기',
        'sticky_apply_close' => '닫기',
    ],

    // 서버 명령어
    // 체험판 모드 (docs/policies/05-trial-mode.md)
    'trial' => [
        'nickname' => '체험판 사용자',
        'admin_notice' => ':minutes분이 지나면 만든 페이지와 이미지가 모두 지워집니다.',
    ],

    // php artisan db:seed (DatabaseSeeder)
    'seed' => [
        'admin_nickname' => '관리자',
        'admin_created' => '최고관리자를 만들었습니다: :email',
        'admin_exists' => '최고관리자가 이미 있어서 그대로 둡니다: :email',
        'admin_skipped' => '.env 에 ADMIN_EMAIL, ADMIN_PASSWORD 가 없어서 최고관리자를 만들지 않았습니다.',
        'admin_invalid_password' => 'ADMIN_PASSWORD 가 비밀번호 규칙(8자 이상, 영문·숫자·특수문자 포함)에 맞지 않아 최고관리자를 만들지 않았습니다.',
    ],

    'commands' => [
        'create_admin' => [
            'ask_email' => '이메일',
            'ask_nickname' => '닉네임 (2~20자)',
            'ask_password' => '비밀번호 (8자 이상, 영문·숫자·특수문자 포함)',
            'ask_password_confirmation' => '비밀번호 확인',
            'invalid_email' => '이메일 형식이 아닙니다.',
            'confirm_promote' => '이미 가입된 이메일입니다. 이 계정을 최고관리자로 변경하시겠습니까?',
            'promoted' => '최고관리자로 변경했습니다.',
            'sample_created' => '예시 페이지도 만들었습니다.',
            'created' => '최고관리자를 만들었습니다.',
        ],
    ],

    // 메일 (docs/policies/01-signup.md "메일")
    'mail' => [
        'registration_code' => [
            'subject' => '[프로모빌더] 회원가입 인증 코드',
            'title' => '회원가입 인증 코드입니다',
            'intro' => '아래 코드를 복사하여 가입 화면에 붙여 넣어 주세요. 대소문자까지 정확히 일치해야 합니다.',
            'expires' => '이 코드는 :minutes분 동안 유효합니다.',
            'ignore' => '회원가입을 요청하지 않으셨다면 이 메일은 무시하셔도 됩니다.',
        ],
        'password_reset_code' => [
            'subject' => '[프로모빌더] 비밀번호 찾기 인증 코드',
            'title' => '비밀번호 찾기 인증 코드입니다',
            'intro' => '아래 코드를 복사하여 비밀번호 찾기 화면에 붙여 넣어 주세요. 대소문자까지 정확히 일치해야 합니다.',
            'expires' => '이 코드는 :minutes분 동안 유효합니다.',
            'ignore' => '비밀번호 찾기를 요청하지 않으셨다면 이 메일은 무시하셔도 됩니다. 비밀번호는 바뀌지 않습니다.',
        ],
        'password_changed' => [
            'subject' => '[프로모빌더] 비밀번호가 변경되었습니다',
            'title' => '비밀번호가 변경되었습니다',
            'intro' => ':time 에 계정의 비밀번호가 변경되었습니다. 다른 기기에서는 다시 로그인해야 합니다.',
            'warning' => '본인이 변경하지 않았다면 즉시 비밀번호 찾기로 비밀번호를 다시 설정해 주세요.',
            'time_format' => 'Y년 n월 j일 H:i',
        ],
    ],

    'export' => [
        'columns' => ['신청일시', '이름', '전화번호', '유입경로', '상태', '메모'],
        'direct_source' => '직접 유입',
    ],

    // page.js 가 서버에 보내기 전에 직접 보여주는 문구
    'client' => [
        'preview_not_saved' => '미리보기에서는 신청이 저장되지 않습니다.',
        'network_error' => '연결이 불안정합니다. 잠시 후 다시 시도해 주세요.',
        'slide_label' => '{n}번째 이미지',
    ],
];
