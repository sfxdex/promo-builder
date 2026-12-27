<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\ViewHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 로그인 여부는 라우트의 auth:sanctum 이 확인해요.
    }

    /** 주소는 소문자로 저장해요. 공개 주소 조회와 캐시 키가 같은 값을 쓰게. (docs/policies/04-content-safety.md) */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => mb_strtolower(trim($this->input('slug')))]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash:ascii', 'unique:pages,slug'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $this->endsAtRules(),
            'variables' => ['nullable', 'array', 'max:20'],
            'variables.*.key' => ['required', 'string', 'max:30', 'distinct'],
            'variables.*.value' => ['nullable', 'string', 'max:255'],
            'template' => ['nullable', Rule::in(array_keys(config('builder.templates')))],
            'theme' => ['nullable', 'array'],
            'theme.primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.font' => ['nullable', Rule::in(array_keys(config('builder.fonts')))],
            'theme.apply_layout' => ['nullable', Rule::in(array_keys(config('builder.apply_layouts')))],
            'og_description' => ['nullable', 'string', 'max:200'],
            'og_image' => ['nullable', 'string', 'max:500', 'regex:'.ViewHelper::IMAGE_URL_PATTERN],
        ];
    }

    /** 시작일이 있을 때만 '종료일은 시작일 이후' 규칙을 붙여요. */
    private function endsAtRules(): array
    {
        $rules = ['nullable', 'date'];

        if ($this->filled('starts_at')) {
            $rules[] = 'after:starts_at';
        }

        return $rules;
    }
}
