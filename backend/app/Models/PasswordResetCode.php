<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasVerificationCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * 비밀번호 찾기 인증 코드 (docs/policies/03-password.md)
 *
 * @property int $id
 * @property string $email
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
class PasswordResetCode extends Model
{
    use HasVerificationCode, Prunable;

    protected $fillable = [
        'email',
        'code',
        'attempts',
        'send_count',
        'send_window_started_at',
        'last_sent_at',
        'expires_at',
        'ip',
    ];

    protected $hidden = ['code'];

    protected function casts(): array
    {
        return [
            'send_window_started_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDay());
    }
}
