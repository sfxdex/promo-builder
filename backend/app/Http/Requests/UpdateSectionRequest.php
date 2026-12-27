<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\SectionTypeRegistry;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $section = $this->route('section');
        $type = app(SectionTypeRegistry::class)->get($section->type);

        return array_merge([
            'content' => ['required', 'array'],
            'is_visible' => ['sometimes', 'boolean'],
        ], $type->rules());
    }
}
