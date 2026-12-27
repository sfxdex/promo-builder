<?php

declare(strict_types=1);

namespace App\Support;

/** 메일 인증 코드: 영문 대소문자 + 숫자 8자리, 대소문자까지 정확히 맞아야 해요. (docs/policies/01-signup.md) */
class VerificationCode
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    public static function generate(): string
    {
        $length = (int) config('builder.auth.code_length');
        $last = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $last)];
        }

        return $code;
    }

    /** 복사할 때 딸려 온 앞뒤 공백만 지워요. 대소문자나 다른 글자는 바꾸지 않아요. */
    public static function normalize(string $input): string
    {
        return trim($input);
    }
}
