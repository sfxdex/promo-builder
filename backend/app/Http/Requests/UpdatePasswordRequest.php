<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 로그인한 상태에서 비밀번호 변경. 새 비밀번호는 현재 비밀번호와 달라야 해요. */
class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', RegisterRequest::passwordRule()],
        ];
    }
}
