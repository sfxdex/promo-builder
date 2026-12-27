<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\SectionTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 저장 전 미리보기 요청. 그릴 수 있는 모양인지만 보고, 세부 규칙은 저장할 때(UpdateSectionRequest) 확인해요. */
class PreviewPageRequest extends FormRequest
{
    private const MAX_SECTIONS = 50;

    public function authorize(): bool
    {
        return true; // 본인 페이지인지는 컨트롤러에서 Gate 로 확인해요.
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:100'],
            'variables' => ['nullable', 'array', 'max:20'],
            'variables.*.key' => ['nullable', 'string', 'max:30'],
            'variables.*.value' => ['nullable', 'string', 'max:255'],
            'theme' => ['nullable', 'array'],
            'theme.primary_color' => ['nullable', 'string'],
            'theme.font' => ['nullable', 'string'],
            'theme.apply_layout' => ['nullable', 'string'],
            'sections' => ['present', 'array', 'max:'.self::MAX_SECTIONS],
            'sections.*.id' => ['nullable', 'integer'],
            'sections.*.type' => ['required', 'string', Rule::in(app(SectionTypeRegistry::class)->keys())],
            'sections.*.content' => ['present', 'array'],
            'sections.*.is_visible' => ['required', 'boolean'],
        ];
    }
}
