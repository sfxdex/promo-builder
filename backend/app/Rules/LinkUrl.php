<?php

declare(strict_types=1);

namespace App\Rules;

use App\Builder\ViewHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** 링크 주소 형식 검사. 허용 형식은 ViewHelper::LINK_URL_PATTERN 한 곳에서 관리해요. */
class LinkUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) !== '' && ! preg_match(ViewHelper::LINK_URL_PATTERN, trim($value))) {
            $fail('validation.link_url')->translate();
        }
    }
}
