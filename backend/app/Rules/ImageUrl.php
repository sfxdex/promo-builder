<?php

declare(strict_types=1);

namespace App\Rules;

use App\Builder\ViewHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** 이미지 주소 형식 검사. 화면에 그릴 때(ViewHelper::safeImageUrl)와 같은 규칙이에요. */
class ImageUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) !== '' && ! preg_match(ViewHelper::IMAGE_URL_PATTERN, trim($value))) {
            $fail('validation.image_url')->translate();
        }
    }
}
