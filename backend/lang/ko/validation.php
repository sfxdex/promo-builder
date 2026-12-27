<?php

declare(strict_types=1);

/* 입력값 검증 문구. 에러는 입력칸 바로 아래에 보여서 :attribute 를 넣지 않고, 항목별 문구는 custom 에 둬요. */

return [
    'accepted' => '동의가 필요합니다.',
    'after' => ':date 이후로 입력해 주세요.',
    'alpha_dash' => '영문, 숫자, -, _ 만 사용할 수 있습니다.',
    'array' => '목록 형식이 아닙니다.',
    'boolean' => '참/거짓 값이어야 합니다.',
    'confirmed' => '확인 값이 일치하지 않습니다.',
    'date' => '날짜 형식이 아닙니다.',
    'email' => '이메일 형식으로 입력해 주세요.',
    'image' => '이미지 파일만 올릴 수 있습니다.',
    'in' => '선택할 수 없는 값입니다.',
    'integer' => '숫자로 입력해 주세요.',
    'max' => [
        'array' => ':max개까지만 넣을 수 있습니다.',
        'file' => ':max킬로바이트 이하 파일만 올릴 수 있습니다.',
        'numeric' => ':max 이하로 입력해 주세요.',
        'string' => ':max자 이하로 입력해 주세요.',
    ],
    'mimes' => ':values 파일만 올릴 수 있습니다.',
    'link_url' => '링크는 https:// 주소, /로 시작하는 경로, #앵커, tel:, mailto: 형식으로 입력해 주세요.',
    'image_url' => '이미지 주소 형식이 올바르지 않습니다.',
    'min' => [
        'array' => ':min개 이상 넣어 주세요.',
        'file' => ':min킬로바이트 이상 파일이어야 합니다.',
        'numeric' => ':min 이상으로 입력해 주세요.',
        'string' => ':min자 이상 입력해 주세요.',
    ],
    'numeric' => '숫자로 입력해 주세요.',
    // 비밀번호 규칙 (Password::min(8)->letters()->numbers()->symbols())
    'password' => [
        'letters' => '영문을 하나 이상 포함해 주세요.',
        'mixed' => '대문자와 소문자를 하나 이상씩 포함해 주세요.',
        'numbers' => '숫자를 하나 이상 포함해 주세요.',
        'symbols' => '특수문자를 하나 이상 포함해 주세요.',
        'uncompromised' => '유출된 적이 있는 비밀번호입니다. 다른 비밀번호를 사용해 주세요.',
    ],
    'regex' => '형식이 올바르지 않습니다.',
    'required' => '꼭 입력해 주세요.',
    'string' => '글자로 입력해 주세요.',
    'unique' => '이미 사용 중입니다.',
    'url' => '올바른 주소(URL)를 입력해 주세요.',

    'custom' => [
        // 로그인
        'email' => ['required' => '이메일을 입력해 주세요.', 'unique' => '이미 가입된 이메일입니다.'],
        'password' => [
            'required' => '비밀번호를 입력해 주세요.',
            'confirmed' => '비밀번호 확인이 일치하지 않습니다.',
            'different' => '현재 비밀번호와 다른 비밀번호를 입력해 주세요.',
        ],
        'current_password' => ['required' => '현재 비밀번호를 입력해 주세요.'],

        // 회원가입
        'nickname' => ['required' => '닉네임을 입력해 주세요.'],
        'code' => ['required' => '인증 코드를 입력해 주세요.'],
        'agree_terms' => ['accepted' => '이용약관에 동의해 주세요.'],
        'agree_privacy' => ['accepted' => '개인정보 수집·이용에 동의해 주세요.'],

        // 페이지 설정
        'slug' => [
            'unique' => '이미 사용 중인 주소입니다.',
            'alpha_dash' => '주소는 영문, 숫자, -, _ 만 사용할 수 있습니다.',
        ],
        'ends_at' => ['after' => '종료일은 시작일보다 뒤여야 합니다.'],
        'og_description' => ['max' => '페이지 설명은 :max자까지 입력할 수 있습니다.'],
        'theme.primary_color' => ['regex' => '색은 #1f5eff 처럼 # 과 6자리로 써 주세요.'],
        'og_image' => ['regex' => '이미지 주소 형식이 올바르지 않습니다.'],
        'variables.*.key' => ['distinct' => '같은 이름의 변수가 이미 있습니다.'],

        // 공개 페이지 신청 폼
        'name' => ['required' => '이름을 입력해 주세요.'],
        'phone' => [
            'required' => '휴대폰 번호를 입력해 주세요.',
            'regex' => '휴대폰 번호를 정확히 입력해 주세요.',
        ],
        'agree' => ['accepted' => '개인정보 수집에 동의해 주세요.'],

        // 신청 폼 추가 질문. :attribute 자리에 질문 이름이 들어가요. (StoreApplicationRequest::attributes)
        'answers.*' => [
            'required' => ':attribute 항목을 입력해 주세요.',
            'max' => ':attribute 항목은 :max자까지 입력할 수 있습니다.',
            'numeric' => ':attribute 항목은 숫자로 입력해 주세요.',
            'date_format' => ':attribute 항목은 날짜를 골라 주세요.',
            'in' => ':attribute 항목에서 선택할 수 없는 값입니다.',
            'array' => ':attribute 항목을 다시 골라 주세요.',
            'min' => ':attribute 항목을 하나 이상 골라 주세요.',
        ],
        'answers.*.*' => ['in' => ':attribute 항목에서 선택할 수 없는 값입니다.'],

        // 관리자: 신청 폼 추가 질문 만들기
        'content.questions.*.options' => ['required_if' => '고르기 종류는 선택지를 한 줄에 하나씩 써 주세요.'],

        // 이미지 업로드
        'file' => [
            'max' => '이미지는 5MB 이하만 올릴 수 있습니다.',
            'uploaded' => '이미지를 올리지 못했습니다. 5MB 이하 이미지인지 확인해 주세요.',
            'image' => '이미지 파일만 올릴 수 있습니다.',
            'mimes' => 'jpg, png, gif, webp 이미지만 올릴 수 있습니다.',
        ],
    ],

    'attributes' => [],
];
