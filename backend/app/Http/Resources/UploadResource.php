<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 이미지 보관함의 이미지 한 장.
 *
 * @mixin Upload
 */
class UploadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'original_name' => $this->original_name,
            'size' => $this->size,
            'created_at' => $this->created_at,
        ];
    }
}
