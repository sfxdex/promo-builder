<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Builder\SectionTypeRegistry;
use App\Builder\SectionTypes\ApplyForm;
use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSectionRequest;
use App\Http\Requests\UpdateSectionRequest;
use App\Http\Resources\SectionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Page;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SectionController extends Controller
{
    /** 섹션 추가 (항상 맨 아래에 붙어요) */
    public function store(StoreSectionRequest $request, Page $page, SectionTypeRegistry $registry): JsonResponse
    {
        Gate::authorize('update', $page);

        $type = $registry->get($request->input('type'));
        $this->ensureSingleApplyForm($page, $type->key());
        $lastOrder = Section::where('page_id', $page->id)->max('sort_order') ?? 0;

        $section = $page->sections()->create([
            'type' => $type->key(),
            'content' => $request->input('content') ?? $type->defaultContent(),
            'sort_order' => $lastOrder + 1,
            'is_visible' => true,
        ]);

        return ApiResponse::success(SectionResource::make($section), ResultCode::SECTION_CREATED);
    }

    /** 섹션 내용 수정 */
    public function update(UpdateSectionRequest $request, Page $page, Section $section): JsonResponse
    {
        Gate::authorize('update', $page);

        $section->content = $request->input('content');

        if ($request->has('is_visible')) {
            $section->is_visible = $request->boolean('is_visible');
        }

        $section->save();

        return ApiResponse::success(SectionResource::make($section), ResultCode::UPDATED);
    }

    /** 섹션 복제: 같은 내용으로 바로 아래에 하나 더 만들어요. */
    public function duplicate(Page $page, Section $section): JsonResponse
    {
        Gate::authorize('update', $page);
        $this->ensureSingleApplyForm($page, $section->type);

        $copy = DB::transaction(function () use ($page, $section) {
            // 아래 섹션들을 한 칸씩 밀고 그 자리에 넣어요.
            Section::where('page_id', $page->id)->where('sort_order', '>', $section->sort_order)->increment('sort_order');

            $copy = $section->replicate();
            $copy->sort_order = $section->sort_order + 1;
            $copy->save();

            return $copy;
        });

        return ApiResponse::success(SectionResource::make($copy), ResultCode::SECTION_DUPLICATED);
    }

    /** 신청폼은 페이지에 하나만 둬요. (docs/policies/02-apply-layout.md) */
    private function ensureSingleApplyForm(Page $page, string $type): void
    {
        if ($type === ApplyForm::KEY && $page->sections()->where('type', ApplyForm::KEY)->exists()) {
            throw new ApiException(ResultCode::APPLY_FORM_ALREADY_EXISTS);
        }
    }

    public function destroy(Page $page, Section $section): JsonResponse
    {
        Gate::authorize('update', $page);

        $section->delete();

        return ApiResponse::success(code: ResultCode::SECTION_DELETED);
    }

    /**
     * 순서 바꾸기. 화면에 보이는 순서대로 섹션 id 배열을 받아요.
     * 예) { "ids": [3, 1, 2] }
     */
    public function reorder(Request $request, Page $page): JsonResponse
    {
        Gate::authorize('update', $page);

        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $currentIds = $page->sections()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $requestIds = collect($data['ids'])->map(fn ($id) => (int) $id)->sort()->values()->all();

        // 이 페이지의 섹션 id 가 빠짐없이, 중복 없이 와야 해요.
        if ($currentIds !== $requestIds) {
            throw new ApiException(ResultCode::SECTION_ORDER_MISMATCH);
        }

        DB::transaction(function () use ($data, $page) {
            foreach ($data['ids'] as $index => $id) {
                Section::where('page_id', $page->id)->where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return ApiResponse::success(SectionResource::collection($page->sections()->get()), ResultCode::SECTIONS_REORDERED);
    }
}
