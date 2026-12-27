<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Builder\PageRenderer;
use App\Models\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class PublicPageController extends Controller
{
    /** 그린 HTML 은 캐시하고, 기간(시작 전/종료)은 캐시 밖에서 매번 확인해요. 없는 주소는 기본 404 화면. */
    public function show(string $slug, PageRenderer $renderer): Response
    {
        $page = Page::where('slug', mb_strtolower($slug))
            ->publiclyVisible()
            ->firstOrFail();

        if ($page->hasNotStarted()) {
            return response()->view('published.status', [
                'title' => $page->title,
                'message' => __('builder.public_page.not_started_title'),
                'detail' => __('builder.public_page.not_started_detail', [
                    'date' => $page->starts_at->format(__('builder.public_page.date_format')),
                ]),
            ]);
        }

        if ($page->hasEnded()) {
            return response()->view('published.status', [
                'title' => $page->title,
                'message' => __('builder.public_page.ended_title'),
                'detail' => __('builder.public_page.ended_detail'),
            ]);
        }

        $html = Cache::remember(
            Page::cacheKey($slug),
            config('builder.page_cache_seconds'),
            fn () => $renderer->renderPublished($page)
        );

        // 브라우저 캐시는 짧게. 다시 발행하면 1분 안에 반영돼요.
        $response = response($html)->header('Cache-Control', 'public, max-age=60');

        // 체험판 페이지는 검색엔진에 나오지 않게 해요. (docs/policies/05-trial-mode.md)
        return $page->user?->isTrial() ? $response->header('X-Robots-Tag', 'noindex, nofollow') : $response;
    }
}
