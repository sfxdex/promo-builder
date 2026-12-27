<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasVerificationCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * 가입 대기 (docs/policies/01-signup.md)
 *
 * @property int $id
 * @property string $email
 * @property string $nickname
 * @property string $password 해시
 * @property string $code 해시
 * @property int $attempts
 * @property int $send_count
 * @property Carbon $send_window_started_at
 * @property Carbon $last_sent_at
 * @property Carbon $expires_at
 * @property string|null $ip
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PendingRegistration extends Model
{
    use HasVerificationCode, Prunable;

    protected $fillable = [
        'email',
        'nickname',
        'password',
        'code',
        'attempts',
        'send_count',
        'send_window_started_at',
        'last_sent_at',
        'expires_at',
        'ip',
    ];

    protected $hidden = [
        'password',
        'code',
    ];

    protected function casts(): array
    {
        return [
            'send_window_started_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** 하루 지난 가입 대기는 지워요. (model:prune 이 매일 실행) */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDay());
    }
}
