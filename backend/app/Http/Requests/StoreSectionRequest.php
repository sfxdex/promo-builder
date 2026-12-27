<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\SectionTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $registry = app(SectionTypeRegistry::class);

        $rules = [
            'type' => ['required', 'string', Rule::in($registry->keys())],
            'content' => ['nullable', 'array'],
        ];

        // content 를 같이 보냈으면 그 섹션 타입의 규칙으로 검사해요.
        // 안 보냈으면 컨트롤러에서 기본값으로 채워요.
        $type = $this->input('type');
        if ($this->has('content') && is_string($type) && $registry->has($type)) {
            $rules = array_merge($rules, $registry->get($type)->rules());
        }

        return $rules;
    }
}
