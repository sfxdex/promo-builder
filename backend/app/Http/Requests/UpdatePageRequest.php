<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\ViewHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 본인 페이지인지는 컨트롤러에서 Gate 로 확인해요.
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
        $pageId = $this->route('page')->id;

        return [
            'title' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('pages', 'slug')->ignore($pageId)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $this->endsAtRules(),
            'variables' => ['nullable', 'array', 'max:20'],
            'variables.*.key' => ['required', 'string', 'max:30', 'distinct'],
            'variables.*.value' => ['nullable', 'string', 'max:255'],
            'theme' => ['nullable', 'array'],
            'theme.primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.font' => ['nullable', Rule::in(array_keys(config('builder.fonts')))],
            'theme.apply_layout' => ['nullable', Rule::in(array_keys(config('builder.apply_layouts')))],
            'og_description' => ['nullable', 'string', 'max:200'],
            'og_image' => ['nullable', 'string', 'max:500', 'regex:'.ViewHelper::IMAGE_URL_PATTERN],
        ];
    }

    /** 시작일(이번에 보낸 값, 없으면 저장된 값)이 있으면 '종료일은 시작일 이후' 규칙을 붙여요. */
    private function endsAtRules(): array
    {
        $rules = ['nullable', 'date'];

        if ($this->filled('starts_at')) {
            $rules[] = 'after:starts_at';
        } elseif (! $this->has('starts_at') && $this->route('page')->starts_at) {
            // 종료일만 보내도 이미 저장된 시작일보다 뒤여야 해요.
            $rules[] = 'after:'.$this->route('page')->starts_at->toDateTimeString();
        }

        return $rules;
    }
}
