<?php

declare(strict_types=1);

/* 법적 문구는 이 파일에만 둬요. 다른 곳에 쓰면 LegalTextRules 테스트가 실패해요. (AGENTS.md "법적 문구 규칙") */

return [
    // 회원가입 동의 항목. GET /auth/register/agreements 로 내려가고, key 는 가입 요청의 agree_{key} 와 같아요.
    'agreements' => [
        [
            'key' => 'terms',
            'label' => '[필수] 이용약관에 동의합니다.',
            'items' => [
                '페이지로 받은 신청자 개인정보에 대한 책임은 해당 페이지를 발행한 회원에게 있습니다.',
                '신고되었거나 불법으로 판단된 페이지는 통보 없이 삭제될 수 있습니다.',
            ],
        ],
        [
            'key' => 'privacy',
            'label' => '[필수] 개인정보 수집·이용에 동의합니다.',
            'items' => [
                '수집 항목: 이메일, 닉네임, 비밀번호(암호화 저장), 접속 IP',
                '수집 목적: 회원 식별 및 로그인, 불법·유해 콘텐츠 대응',
                '보유 기간: 회원 탈퇴 후 1년간 보관한 뒤 파기',
            ],
        ],
    ],

    // 관리자 신청 목록 안내 (GET /api/builder-options 의 notices 로 내려가요)
    'applications' => [
        'retention_notice' => '보관 기간(:days일)이 지난 신청은 자동으로 삭제됩니다.',
    ],

    // 공개 페이지 신청 폼 (sections/apply_form.blade.php, SectionTypes/ApplyForm.php)
    'apply_form' => [
        'section_description' => '이름, 전화번호, 개인정보 동의 + 직접 만드는 추가 질문(최대 10개)을 받는 신청 폼 (앵커: #apply)',
        'privacy_field_label' => '개인정보 수집 안내 (목적, 항목, 보관 기간)',
        'default_privacy_text' => "수집 목적: 이벤트 안내 연락\n수집 항목: 이름, 휴대폰 번호\n보관 기간: 신청일로부터 180일 후 자동 삭제",
        'extra_items' => '추가 수집 항목: :items',
        'right_to_refuse' => '개인정보 수집에 동의하지 않으실 수 있으며, 동의하지 않으시면 신청하실 수 없습니다.',
        'consent_label' => '개인정보 수집 및 이용에 동의합니다. (필수)',
    ],

    // 체험판으로 발행한 공개 페이지 맨 위 띠 (docs/policies/05-trial-mode.md)
    'trial' => [
        'page_notice' => '이 페이지는 체험판으로 만든 페이지입니다. 실제 개인정보를 입력하지 마세요.',
    ],
];
