<?php

declare(strict_types=1);

use App\Builder\SectionTypes;

return [

    /*
     | 관리자 화면에서 고를 수 있는 섹션 타입(에셋) 목록.
     | 새 에셋을 만들면 여기에 한 줄 추가하면 돼요. 순서대로 화면에 보여요.
     */
    'section_types' => [
        SectionTypes\MainBanner::class,
        SectionTypes\CardGrid::class,
        SectionTypes\StatHighlight::class,
        SectionTypes\PeopleGrid::class,
        SectionTypes\VideoThree::class,
        SectionTypes\ImageSlider::class,
        SectionTypes\SingleImage::class,
        SectionTypes\Faq::class,
        SectionTypes\ApplyForm::class,
        SectionTypes\TextNotice::class,
    ],

    /*
     | 버튼 링크에 쓸 수 있는 앵커 별칭. 왼쪽처럼 쓰면 오른쪽으로 바꿔서 그려요.
     | 관리자 안내에 "#신청" 이라고 적어 두었기 때문에 한글 앵커도 신청 폼으로 연결해요.
     */
    'anchor_aliases' => [
        '#신청' => '#apply',
        '#신청하기' => '#apply',
    ],

    /*
     | 페이지 테마에서 고를 수 있는 글꼴. css 는 공개 페이지에서 불러올 웹폰트 주소예요.
     */
    'fonts' => [
        'pretendard' => [
            'label' => '프리텐다드 (깔끔한 기본)',
            'css' => 'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css',
            'family' => "Pretendard, -apple-system, BlinkMacSystemFont, 'Apple SD Gothic Neo', sans-serif",
        ],
        'noto_serif' => [
            'label' => '본명조 (고급스러운 느낌)',
            'css' => 'https://fonts.googleapis.com/css2?family=Noto+Serif+KR:wght@400;700;900&display=swap',
            'family' => "'Noto Serif KR', serif",
        ],
        'gowun_dodum' => [
            'label' => '고운돋움 (부드러운 느낌)',
            'css' => 'https://fonts.googleapis.com/css2?family=Gowun+Dodum&display=swap',
            'family' => "'Gowun Dodum', sans-serif",
        ],
    ],

    // 테마를 고르지 않았을 때
    'default_theme' => [
        'primary_color' => '#1f5eff',
        'font' => 'pretendard',
        'apply_layout' => 'inline',
    ],

    // 신청폼 위치 (docs/policies/02-apply-layout.md)
    'apply_layouts' => [
        'inline' => '기본 (섹션 순서대로)',
        'sticky' => '따라다니기 (PC 오른쪽 고정, 모바일 하단 버튼)',
    ],

    /*
     | 새 페이지를 만들 때 고르는 시작 구성. sections 의 에셋이 기본 내용으로 순서대로 들어가요.
     */
    'templates' => [
        'blank' => ['label' => '빈 페이지', 'sections' => []],
        'event' => [
            'label' => '이벤트 기본 구성 (배너, 고민 카드, 숫자, 자주 묻는 질문, 신청 폼)',
            'sections' => ['main_banner', 'card_grid', 'stat_highlight', 'faq', 'apply_form'],
        ],
    ],

    // 신청 처리 상태
    'application_statuses' => [
        'pending' => '대기',
        'confirmed' => '확정',
        'canceled' => '취소',
    ],

    // 공개 페이지 HTML 을 Redis 에 캐시하는 시간(초)
    'page_cache_seconds' => 600,

    // 신청 정보 보관 기간(일)
    'application_retention_days' => (int) env('APPLICATION_RETENTION_DAYS', 180),

    // 회원가입 인증 코드 (docs/policies/01-signup.md)
    // 시더가 만드는 최고관리자. 값은 .env 에만 둬요. 비밀번호가 비어 있으면 만들지 않아요.
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // 체험판 모드 (docs/policies/05-trial-mode.md)
    'trial' => [
        'enabled' => (bool) env('TRIAL_MODE', false),
        'minutes' => 60,
        'max_per_ip_per_hour' => 3,
        'max_active' => 50,
        'max_pages' => 3,
        'max_uploads' => 20,
    ],

    'auth' => [
        'code_length' => 8,
        'code_ttl_minutes' => 10,
        'code_max_attempts' => 5,
        'resend_cooldown_seconds' => 60,
        'resend_max_per_hour' => 5,
        'register_max_per_hour_per_ip' => 10,
    ],
];
