<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Builder\PageTheme;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 프로모션 페이지.
 * 무거운 발행 스냅샷(published_snapshot)과 user_id 는 화면에서 쓰지 않아서 내보내지 않아요.
 *
 * @mixin Page
 */
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'variables' => $this->variables ?? [],
            'theme' => PageTheme::normalize($this->theme),
            'og_description' => $this->og_description,
            'og_image' => $this->og_image,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // 목록에서 withCount('sections') 했을 때만
            'sections_count' => $this->whenCounted('sections'),
            'applications_count' => $this->whenCounted('applications'),
            // 상세에서 load('sections') 했을 때만
            'sections' => SectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
