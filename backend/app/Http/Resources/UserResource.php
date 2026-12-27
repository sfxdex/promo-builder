<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 관리자 화면에 내보내는 사용자 정보.
 * 비밀번호 해시, remember_token 같은 값이 실수로 나가지 않게 내보낼 필드를 여기서 정해요.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'is_admin' => $this->is_admin,
            'is_trial' => $this->isTrial(),
            'trial_expires_at' => $this->trial_expires_at,
        ];
    }
}
