<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 공개 페이지 방문 기록 한 건.
 *
 * @property int $id
 * @property int $page_id
 * @property string $visitor_id
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property string|null $referrer
 * @property string $visited_on
 * @property Carbon|null $created_at
 */
class PageVisit extends Model
{
    use HasFactory;

    // created_at만 쓰고 updated_at은 없어요.
    public const UPDATED_AT = null;

    protected $fillable = [
        'page_id',
        'visitor_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'referrer',
        'visited_on',
    ];

    // visited_on 은 '2026-12-22' 같은 문자열로 그대로 저장해요. (날짜별 집계를 단순하게 하려고)

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
