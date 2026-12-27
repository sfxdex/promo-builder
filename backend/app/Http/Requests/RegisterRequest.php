<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * 회원가입 입력 (docs/policies/01-signup.md "입력 항목")
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** 이메일은 소문자로 바꿔서 검사하고 저장해요. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        if (is_string($this->input('nickname'))) {
            $this->merge(['nickname' => trim($this->input('nickname'))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'nickname' => ['required', 'string', 'min:2', 'max:20'],
            'password' => ['required', 'string', 'confirmed', self::passwordRule()],
            'agree_terms' => ['accepted'],
            'agree_privacy' => ['accepted'],
        ];
    }

    /** 비밀번호 규칙: 8자 이상, 영문·숫자·특수문자 모두 포함. 관리자 만들기 명령어도 같은 규칙을 써요. */
    public static function passwordRule(): Password
    {
        return Password::min(8)->letters()->numbers()->symbols();
    }
}
