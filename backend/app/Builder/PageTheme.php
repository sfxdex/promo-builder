<?php

declare(strict_types=1);

namespace App\Builder;

/**
 * 페이지 테마 (버튼·강조색, 글꼴).
 * 공개 페이지 CSS(page.css)는 색과 글꼴을 CSS 변수로 쓰고, 여기서 그 변수 값을 만들어요.
 */
final class PageTheme
{
    /**
     * 저장된 테마를 빈 값 없이 정리해요. 모르는 글꼴이나 잘못된 색은 기본값으로.
     *
     * @return array{primary_color: string, font: string, apply_layout: string}
     */
    public static function normalize(mixed $theme): array
    {
        $default = config('builder.default_theme');
        $theme = is_array($theme) ? $theme : [];

        $color = $theme['primary_color'] ?? null;
        $font = $theme['font'] ?? null;
        $applyLayout = $theme['apply_layout'] ?? null;

        return [
            'primary_color' => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $default['primary_color'],
            'font' => is_string($font) && array_key_exists($font, config('builder.fonts')) ? $font : $default['font'],
            'apply_layout' => is_string($applyLayout) && array_key_exists($applyLayout, config('builder.apply_layouts')) ? $applyLayout : $default['apply_layout'],
        ];
    }

    /** 공개 페이지가 불러올 웹폰트 주소 */
    public static function fontCssUrl(array $theme): string
    {
        return config('builder.fonts')[self::normalize($theme)['font']]['css'];
    }

    /**
     * page.css 가 쓰는 CSS 변수.
     * 버튼 글자색은 버튼 색이 어두우면 흰색, 밝으면 검은색으로 정해서 항상 읽히게 해요.
     *
     * @return array<string, string>
     */
    public static function cssVariables(array $theme): array
    {
        $theme = self::normalize($theme);
        $primary = $theme['primary_color'];

        return [
            '--pb-primary' => $primary,
            '--pb-primary-dark' => self::darken($primary, 0.18),
            '--pb-on-primary' => ViewHelper::isDark($primary) ? '#ffffff' : '#111827',
            '--pb-font' => config('builder.fonts')[$theme['font']]['family'],
        ];
    }

    /** 버튼에 마우스를 올렸을 때 쓸 조금 어두운 색 */
    private static function darken(string $hex, float $amount): string
    {
        $channels = array_map(fn (string $pair) => (int) round(hexdec($pair) * (1 - $amount)), str_split(substr($hex, 1), 2));

        return sprintf('#%02x%02x%02x', ...$channels);
    }
}
