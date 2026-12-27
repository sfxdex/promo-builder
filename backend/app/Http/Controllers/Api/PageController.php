<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Builder\PageRenderer;
use App\Builder\SectionTypeRegistry;
use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewPageRequest;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Http\Resources\PageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PageController extends Controller
{
    /** 내 페이지 목록 */
    public function index(Request $request): JsonResponse
    {
        $pages = $request->user()
            ->pages()
            ->withCount(['sections', 'applications'])
            ->latest()
            ->get();

        return ApiResponse::success(PageResource::collection($pages));
    }

    /** 페이지 만들기 (처음에는 항상 초안). 시작 구성을 고르면 그 섹션들을 기본 내용으로 넣어요. */
    public function store(StorePageRequest $request, SectionTypeRegistry $registry): JsonResponse
    {
        $data = $request->safe()->except('template');
        $template = config('builder.templates')[$request->validated('template') ?? 'blank'];

        $page = DB::transaction(function () use ($request, $data, $template, $registry) {
            $this->ensureTrialPageLimit($request->user());
            $page = $request->user()->pages()->create([...$data, 'status' => Page::STATUS_DRAFT]);

            foreach ($template['sections'] as $index => $type) {
                $page->sections()->create([
                    'type' => $type,
                    'content' => $registry->get($type)->defaultContent(),
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                ]);
            }

            return $page;
        });

        return ApiResponse::success(PageResource::make($page->load('sections')), ResultCode::PAGE_CREATED);
    }

    /** 페이지 상세 (섹션 포함) */
    public function show(Page $page): JsonResponse
    {
        Gate::authorize('view', $page);

        return ApiResponse::success(PageResource::make($page->load('sections')));
    }

    /** 페이지 설정 수정 (제목, 주소, 기간, 변수) */
    public function update(UpdatePageRequest $request, Page $page): JsonResponse
    {
        Gate::authorize('update', $page);

        $oldSlug = $page->slug;
        $page->update($request->validated());

        // 주소나 기간이 바뀌었을 수 있으니 공개 페이지 캐시를 지워요.
        Cache::forget(Page::cacheKey($oldSlug));
        Cache::forget(Page::cacheKey($page->slug));

        return ApiResponse::success(PageResource::make($page->load('sections')), ResultCode::UPDATED);
    }

    public function destroy(Page $page): JsonResponse
    {
        Gate::authorize('delete', $page);

        Cache::forget(Page::cacheKey($page->slug));
        $page->delete(); // 섹션, 신청, 방문 기록은 FK cascade 로 같이 지워져요.

        return ApiResponse::success(code: ResultCode::PAGE_DELETED);
    }

    /** 지난 프로모션을 복사해서 날짜만 바꿔 다시 쓰기 */
    public function duplicate(Request $request, Page $page): JsonResponse
    {
        Gate::authorize('view', $page);

        $copy = DB::transaction(function () use ($request, $page) {
            $this->ensureTrialPageLimit($request->user());
            $copy = $page->replicate(['published_snapshot', 'published_at']);
            $copy->title = $page->title.__('builder.page.copy_suffix');
            $copy->slug = $this->makeUniqueSlug(mb_strtolower($page->slug).'-copy');
            $copy->status = Page::STATUS_DRAFT;
            $copy->save();

            foreach ($page->sections as $section) {
                $newSection = $section->replicate();
                $newSection->page_id = $copy->id;
                $newSection->save();
            }

            return $copy;
        });

        return ApiResponse::success(PageResource::make($copy->load('sections')), ResultCode::PAGE_DUPLICATED);
    }

    /** 발행: 지금 내용을 스냅샷으로 저장하고 공개해요. */
    public function publish(Page $page, PageRenderer $renderer): JsonResponse
    {
        Gate::authorize('update', $page);

        if (! $page->sections()->where('is_visible', true)->exists()) {
            throw new ApiException($page->status === Page::STATUS_PUBLISHED
                ? ResultCode::PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE
                : ResultCode::PUBLISH_NO_VISIBLE_SECTION);
        }

        $page->update([
            'status' => Page::STATUS_PUBLISHED,
            'published_snapshot' => $renderer->makeSnapshot($page),
            'published_at' => now(),
        ]);

        Cache::forget(Page::cacheKey($page->slug));

        return ApiResponse::success(PageResource::make($page->load('sections')), ResultCode::PAGE_PUBLISHED);
    }

    /** 발행 취소: 공개 페이지가 404 가 돼요. */
    public function unpublish(Page $page): JsonResponse
    {
        Gate::authorize('update', $page);

        $page->update([
            'status' => Page::STATUS_DRAFT,
            'published_snapshot' => null,
        ]);

        Cache::forget(Page::cacheKey($page->slug));

        return ApiResponse::success(PageResource::make($page->load('sections')), ResultCode::PAGE_UNPUBLISHED);
    }

    /**
     * 저장하지 않은 에디터 내용으로 미리보기 HTML 을 그려요. DB 는 바꾸지 않아요.
     * 에디터는 이 HTML 을 iframe srcdoc 에 넣어서 입력하는 대로 미리보기를 바꿔요.
     */
    public function preview(PreviewPageRequest $request, Page $page, PageRenderer $renderer): JsonResponse
    {
        Gate::authorize('update', $page);

        $data = $request->validated();

        $html = $renderer->renderDraft(
            $page,
            $data['title'] ?? $page->title,
            $data['variables'] ?? [],
            $data['sections'],
            $data['theme'] ?? $page->theme ?? [],
        );

        return ApiResponse::success(['html' => $html]);
    }

    /** 트랜잭션 안에서 불러요. 계정 행을 잠가서 동시에 만들어도 제한을 넘지 않게 해요. */
    private function ensureTrialPageLimit(User $user): void
    {
        if (! $user->isTrial()) {
            return;
        }

        User::whereKey($user->id)->lockForUpdate()->first();
        $max = (int) config('builder.trial.max_pages');

        if ($user->pages()->count() >= $max) {
            throw new ApiException(ResultCode::TRIAL_PAGE_LIMIT, ['max' => $max]);
        }
    }

    private function makeUniqueSlug(string $base): string
    {
        $slug = $base;
        $number = 2;

        while (Page::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }
}
