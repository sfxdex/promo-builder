<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 관리자가 올린 이미지 한 장 (이미지 보관함).
 *
 * @property int $id
 * @property int $user_id
 * @property string $path storage/app/public 기준 경로
 * @property string|null $original_name
 * @property int $size 바이트
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'path',
        'original_name',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** 화면에서 쓰는 주소 */
    public function url(): string
    {
        return '/storage/'.$this->path;
    }
}
