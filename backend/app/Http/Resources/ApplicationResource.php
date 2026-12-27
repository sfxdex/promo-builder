<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 신청 목록의 신청 한 건 (페이지 주인만 보는 화면이라 전화번호 전체를 보여줘요).
 * 중복 확인용 phone_hash 는 내보내지 않아요.
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'utm_source' => $this->utm_source,
            'answers' => $this->answers ?? [],
            'status' => $this->status,
            'memo' => $this->memo,
            'agreed_at' => $this->agreed_at,
            'created_at' => $this->created_at,
        ];
    }
}
