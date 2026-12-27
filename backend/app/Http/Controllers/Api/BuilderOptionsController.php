<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * 관리자 화면이 고르는 목록들 (글꼴, 시작 구성, 신청 상태).
 * 목록은 config/builder.php 한 곳에만 두고, 화면은 이 API 로 받아서 그려요.
 */
class BuilderOptionsController extends Controller
{
    public function show(): JsonResponse
    {
        return ApiResponse::success([
            'fonts' => $this->list(config('builder.fonts'), fn (array $font) => $font['label']),
            'templates' => $this->list(config('builder.templates'), fn (array $template) => $template['label']),
            'application_statuses' => $this->list(config('builder.application_statuses'), fn (string $label) => $label),
            'apply_layouts' => $this->list(config('builder.apply_layouts'), fn (string $label) => $label),
            'default_theme' => config('builder.default_theme'),
            // 화면에 보여줄 법적 안내. 문구는 lang/ko/legal.php 에만 있어요. (AGENTS.md "법적 문구 규칙")
            'notices' => [
                'application_retention' => __('legal.applications.retention_notice', ['days' => config('builder.application_retention_days')]),
            ],
        ]);
    }

    /** ['key' => 값] -> [['key' => 'key', 'label' => '...'], ...] (순서 유지) */
    private function list(array $items, callable $label): array
    {
        $result = [];

        foreach ($items as $key => $item) {
            $result[] = ['key' => $key, 'label' => $label($item)];
        }

        return $result;
    }
}
