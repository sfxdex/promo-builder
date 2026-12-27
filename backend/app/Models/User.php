<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * 회원. 일반 회원과 최고관리자(is_admin), 체험판(trial_expires_at) 계정이 있어요. (docs/policies/01, 05)
 *
 * @property int $id
 * @property string $nickname
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_admin
 * @property string|null $registered_ip
 * @property Carbon|null $trial_expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Authenticatable
{
    // HasApiTokens: Sanctum 인증에 필요해요. (테스트의 Sanctum::actingAs 도 이걸 써요)
    use HasApiTokens, HasFactory, Notifiable;

    // is_admin 은 일부러 빼요. 가입 요청에 is_admin=1 을 끼워 넣어도 관리자가 되지 않게.
    protected $fillable = [
        'nickname',
        'email',
        'password',
    ];

    // 새로 만든 모델에도 DB 기본값과 같은 값이 들어 있게 해요. (없으면 저장 직후 null 로 보여요)
    protected $attributes = [
        'is_admin' => false,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'trial_expires_at' => 'datetime',
        ];
    }

    public function isTrial(): bool
    {
        return $this->trial_expires_at !== null;
    }

    public function isTrialExpired(): bool
    {
        return $this->trial_expires_at?->isPast() === true;
    }

    /** @param  Builder<User>  $query */
    public function scopeTrial(Builder $query): void
    {
        $query->whereNotNull('trial_expires_at');
    }

    /** @param  Builder<User>  $query */
    public function scopeActiveTrial(Builder $query): void
    {
        $query->where('trial_expires_at', '>', now());
    }

    /** @param  Builder<User>  $query */
    public function scopeExpiredTrial(Builder $query): void
    {
        $query->whereNotNull('trial_expires_at')->where('trial_expires_at', '<=', now());
    }

    /** @return HasMany<Upload, $this> */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /** @return HasMany<Page, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }
}
