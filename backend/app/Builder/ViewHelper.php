<?php

declare(strict_types=1);

namespace App\Builder;

/**
 * 섹션 Blade 템플릿에서 쓰는 작은 도우미 함수들.
 */
class ViewHelper
{
    /** 이미지 주소: https 또는 사이트 안 경로(/)만. http(Mixed Content), //외부주소, 따옴표·괄호·공백은 막아요. */
    public const IMAGE_URL_PATTERN = '#^(https://|/(?!/))[^"\'()\s<>]+$#i';

    /** 링크 주소: http(s), 사이트 안 경로(/, //외부주소 제외), 앵커(#), 전화(tel:), 메일(mailto:) */
    public const LINK_URL_PATTERN = '#^(https?://\S+|/(?!/)\S*|\#\S*|tel:[0-9+\-\s]+|mailto:\S+)$#iu';

    /** 배경색이 어두우면 글자를 흰색으로 쓰기 위해 밝기를 계산해요. */
    public static function isDark(?string $hex): bool
    {
        if (! is_string($hex) || ! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            return false;
        }

        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));

        // 사람 눈에 보이는 밝기 공식 (0~255)
        $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;

        return $brightness < 140;
    }

    /**
     * 링크에 javascript: 같은 위험한 주소가 들어가지 않게 막아요.
     * http(s), 사이트 내부 경로(/), 앵커(#), 전화(tel:), 메일(mailto:) 만 허용해요.
     */
    public static function safeUrl(?string $url, array $anchorAliases = []): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '#';
        }

        if (isset($anchorAliases[$url])) {
            return $anchorAliases[$url];
        }

        if (preg_match(self::LINK_URL_PATTERN, $url)) {
            return $url;
        }

        return '#';
    }

    /**
     * Blade 에서 링크를 출력할 때 쓰는 함수. 위험한 주소를 막고, #신청 같은 앵커 별칭(config/builder.php)을 바꿔줘요.
     */
    public static function link(?string $url): string
    {
        return self::safeUrl($url, config('builder.anchor_aliases', []));
    }

    /**
     * CSS background-image 안에 넣을 이미지 주소. 따옴표나 괄호가 있으면 CSS 를 깨뜨릴 수 있어서 버려요.
     */
    public static function safeImageUrl(?string $url): string
    {
        $url = trim((string) $url);

        if (preg_match(self::IMAGE_URL_PATTERN, $url)) {
            return $url;
        }

        return '';
    }

    /** #rrggbb 형식이 아니면 기본색을 써요. 저장 전 미리보기에도 style 속성에 엉뚱한 값이 들어가지 않게 해요. */
    public static function safeColor(?string $hex, string $default): string
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : $default;
    }

    /** 유튜브 주소를 iframe 용 embed 주소로 바꿔요. 못 알아보면 null */
    public static function youtubeEmbedUrl(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $patterns = [
            '#youtu\.be/([A-Za-z0-9_-]{11})#',
            '#youtube\.com/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})#',
            '#youtube\.com/(?:embed|shorts)/([A-Za-z0-9_-]{11})#',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return 'https://www.youtube.com/embed/'.$matches[1];
            }
        }

        return null;
    }

    /** 섹션 배경색 + 글자색 클래스 */
    public static function themeClass(?string $backgroundColor): string
    {
        return self::isDark($backgroundColor) ? 'is-dark' : 'is-light';
    }
}
