<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * 세션(쿠키) 기반 로그인.
 * 관리자 화면은 먼저 GET /sanctum/csrf-cookie 로 CSRF 쿠키를 받고 이 API 를 호출해요.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;      // 1분에 5번까지

    private const DECAY_SECONDS = 60;

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 같은 이메일 + IP 로 계속 틀리면 잠깐 막아요. (무차별 대입 방지)
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw new ApiException(ResultCode::LOGIN_THROTTLED, ['seconds' => $seconds], headers: ['Retry-After' => (string) $seconds]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ApiException::forField('email', ResultCode::LOGIN_FAILED);
        }

        RateLimiter::clear($throttleKey);

        // 로그인 전 세션 ID 를 그대로 쓰면 세션 고정 공격을 당할 수 있어서 새로 발급해요.
        $request->session()->regenerate();

        return ApiResponse::success(UserResource::make(Auth::user()), ResultCode::LOGGED_IN);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(code: ResultCode::LOGGED_OUT);
    }
}
