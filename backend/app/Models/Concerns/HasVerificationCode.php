<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Support\VerificationCode;
use Illuminate\Support\Facades\Hash;

/** 메일 인증 코드 발급·확인 (가입 대기, 비밀번호 찾기 공통). 규칙 값은 config/builder.php 의 auth */
trait HasVerificationCode
{
    /** 새 코드를 해시로 넣고, 메일로 보낼 원래 코드를 돌려줘요. 이전 코드는 무효가 돼요. */
    public function issueCode(): string
    {
        $code = VerificationCode::generate();

        $this->fill([
            'code' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($this->codeTtlMinutes()),
            'last_sent_at' => now(),
        ]);

        return $code;
    }

    public function codeTtlMinutes(): int
    {
        return (int) config('builder.auth.code_ttl_minutes');
    }

    public function resendWaitSeconds(): int
    {
        $cooldown = (int) config('builder.auth.resend_cooldown_seconds');

        return max(0, $cooldown - (int) $this->last_sent_at->diffInSeconds(now()));
    }

    /** 1시간에 보낼 수 있는 횟수를 다 썼는지. 1시간이 지났으면 횟수를 다시 세요. */
    public function reachedSendLimit(): bool
    {
        if ($this->send_window_started_at->lt(now()->subHour())) {
            $this->send_window_started_at = now();
            $this->send_count = 0;
        }

        return $this->send_count >= (int) config('builder.auth.resend_max_per_hour');
    }

    public function countSend(): void
    {
        $this->send_count++;
    }

    /** 코드가 맞는지 확인해요. 틀리면 남은 횟수와 함께 code 칸 에러를 던져요. */
    public function verifyCode(string $input): void
    {
        $maxAttempts = (int) config('builder.auth.code_max_attempts');

        if ($this->attempts >= $maxAttempts) {
            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_LOCKED);
        }

        if ($this->expires_at->isPast()) {
            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_EXPIRED);
        }

        if (Hash::check(VerificationCode::normalize($input), $this->code)) {
            return;
        }

        $this->increment('attempts');
        $remaining = $maxAttempts - $this->attempts;

        if ($remaining <= 0) {
            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_LOCKED);
        }

        throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_INVALID, ['remaining' => $remaining]);
    }
}
