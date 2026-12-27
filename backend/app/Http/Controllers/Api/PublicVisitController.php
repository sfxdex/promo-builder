<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ResultCode;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Page;
use App\Models\PageVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicVisitController extends Controller
{
    /** 공개 페이지가 열릴 때 page.js 가 호출해요. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:100'],
            'visitor_id' => ['required', 'string', 'max:64'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
            'referrer' => ['nullable', 'string', 'max:500'],
        ]);

        $page = Page::where('slug', mb_strtolower($data['slug']))
            ->publiclyVisible()
            ->firstOrFail();

        // 검색엔진, 링크 미리보기 봇은 방문으로 세지 않아요.
        if ($this->isBot((string) $request->userAgent())) {
            return ApiResponse::success(code: ResultCode::VISIT_SKIPPED);
        }

        PageVisit::create([
            'page_id' => $page->id,
            'visitor_id' => $data['visitor_id'],
            'utm_source' => $data['utm_source'] ?? null,
            'utm_medium' => $data['utm_medium'] ?? null,
            'utm_campaign' => $data['utm_campaign'] ?? null,
            'referrer' => $data['referrer'] ?? null,
            'visited_on' => now()->toDateString(),
        ]);

        return ApiResponse::success(code: ResultCode::VISIT_RECORDED);
    }

    private function isBot(string $userAgent): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|kakaotalk-scrap|preview/i', $userAgent);
    }
}
