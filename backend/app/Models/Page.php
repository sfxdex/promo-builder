<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 프로모션 페이지.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $slug
 * @property string $status
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property array<int, array{key: string, value: string|null}>|null $variables
 * @property array{primary_color?: string, font?: string}|null $theme
 * @property string|null $og_description
 * @property string|null $og_image
 * @property array<string, mixed>|null $published_snapshot
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Page extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'status',
        'starts_at',
        'ends_at',
        'variables',
        'theme',
        'og_description',
        'og_image',
        'published_snapshot',
        'published_at',
    ];

    // 목록/상세 API에서 무거운 스냅샷은 빼고 보내요.
    protected $hidden = [
        'published_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'variables' => 'array',
            'theme' => 'array',
            'published_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Section, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Application, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return HasMany<PageVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(PageVisit::class);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function hasNotStarted(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isFuture();
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    /**
     * 공개 페이지 HTML을 Redis에 캐시할 때 쓰는 키
     */
    /**
     * 공개 주소로 보여 줄 수 있는 페이지: 발행됨 + 시간이 지난 체험판 계정의 것이 아님.
     * 체험판은 지우는 명령이 돌기 전이라도 바로 닫아요. (docs/policies/05-trial-mode.md)
     *
     * @param  Builder<Page>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED)
            ->whereDoesntHave('user', fn (Builder $user) => $user->whereNotNull('trial_expires_at')->where('trial_expires_at', '<=', now()));
    }

    /** 대소문자만 다른 주소도 같은 캐시를 보게 소문자로 맞춰요. */
    public static function cacheKey(string $slug): string
    {
        return 'published_page:'.mb_strtolower($slug);
    }
}
