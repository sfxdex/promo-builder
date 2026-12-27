<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 비밀번호 찾기의 마지막 단계: 코드 + 새 비밀번호 (docs/policies/03-password.md) */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', RegisterRequest::passwordRule()],
        ];
    }
}
