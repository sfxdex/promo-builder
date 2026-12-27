<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Responses\ApiResponse;
use App\Mail\PasswordChangedMail;
use App\Mail\PasswordResetCodeMail;
use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/** 비밀번호 찾기. 가입된 이메일인지 드러나지 않게 응답은 항상 같아요. (docs/policies/03-password.md) */
class PasswordResetController extends Controller
{
    private const HOUR_SECONDS = 3600;

    public function forgot(Request $request): JsonResponse
    {
        $this->throttleByIp($request);

        $email = mb_strtolower(trim((string) $request->validate(['email' => ['required', 'string', 'email']])['email']));

        if (User::where('email', $email)->exists()) {
            $this->sendCodeIfAllowed($email, $request->ip());
        }

        return ApiResponse::success([
            'email' => $email,
            'expires_in' => (int) config('builder.auth.code_ttl_minutes') * 60,
            'resend_after' => (int) config('builder.auth.resend_cooldown_seconds'),
        ], ResultCode::PASSWORD_RESET_CODE_SENT);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $email = mb_strtolower(trim($data['email']));
        $resetCode = PasswordResetCode::firstWhere('email', $email);
        $user = User::firstWhere('email', $email);

        if (! $resetCode || ! $user) {
            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_EXPIRED);
        }

        $resetCode->verifyCode($data['code']);

        DB::transaction(function () use ($user, $resetCode, $data) {
            // 비밀번호 해시가 바뀌면 Sanctum 이 다른 기기의 세션을 다음 요청에서 끊어요.
            $user->forceFill(['password' => $data['password']])->save();
            $resetCode->delete();
        });

        Mail::to($user->email)->send(new PasswordChangedMail);

        return ApiResponse::success(code: ResultCode::PASSWORD_RESET_COMPLETED);
    }

    // ---------------------------------------------------------------

    private function throttleByIp(Request $request): void
    {
        $key = 'password-forgot:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('builder.auth.register_max_per_hour_per_ip'))) {
            $seconds = RateLimiter::availableIn($key);

            throw new ApiException(ResultCode::TOO_MANY_REQUESTS, headers: ['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($key, self::HOUR_SECONDS);
    }

    /** 다시 받기 제한에 걸리면 조용히 보내지 않아요. (에러를 주면 가입된 이메일인 게 드러나서) */
    private function sendCodeIfAllowed(string $email, ?string $ip): void
    {
        $resetCode = PasswordResetCode::firstWhere('email', $email);

        if ($resetCode && ($resetCode->resendWaitSeconds() > 0 || $resetCode->reachedSendLimit())) {
            return;
        }

        if ($resetCode) {
            $resetCode->countSend();
        } else {
            $resetCode = new PasswordResetCode(['email' => $email, 'send_count' => 1, 'send_window_started_at' => now()]);
        }

        $resetCode->ip = $ip;
        $code = $resetCode->issueCode();
        $resetCode->save();

        Mail::to($email)->send(new PasswordResetCodeMail($code, $resetCode->codeTtlMinutes()));
    }
}
