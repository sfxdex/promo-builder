<?php

declare(strict_types=1);

// 관리자 화면과 공개 페이지가 모두 같은 도메인이라 다른 출처는 열지 않아요. (docs/policies/04-content-safety.md)
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_filter([env('APP_URL')]),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
