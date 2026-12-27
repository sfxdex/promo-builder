<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/** 회원가입 없이 바로 써 보는 체험판 계정. (docs/policies/05-trial-mode.md) */
class TrialController extends Controller
{
    /** 로그아웃해도 같은 브라우저의 체험판을 찾기 위한 쿠키. 값은 Laravel 이 암호화해요. */
    public const COOKIE = 'pb_trial';

    /** 로그인 화면이 체험판 버튼을 보여줄지 정할 때 써요. */
    public function show(Request $request): JsonResponse
    {
        $minutes = (int) config('builder.trial.minutes');

        return ApiResponse::success([
            'enabled' => (bool) config('builder.trial.enabled'),
            'minutes' => $minutes,
            'notice' => __('builder.trial.admin_notice', ['minutes' => $minutes]),
            'resumable' => $this->trialFromCookie($request) !== null,
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        if (! config('builder.trial.enabled')) {
            throw new ApiException(ResultCode::NOT_FOUND);
        }

        // 같은 브라우저에서 다시 누르면 새로 만들지 않고 이어서 써요. 로그아웃했어도 쿠키로 찾아요.
        $current = $request->user();
        if ($current && ! $current->isTrialExpired()) {
            return ApiResponse::success(UserResource::make($current), ResultCode::TRIAL_STARTED);
        }

        $previous = $this->trialFromCookie($request);
        if ($previous) {
            return $this->loginAs($request, $previous);
        }

        $this->ensureCanCreate($request->ip());

        $user = new User;
        $user->forceFill([
            'nickname' => __('builder.trial.nickname'),
            'email' => 'trial-'.Str::lower(Str::random(24)).'@trial.invalid',
            'password' => Str::random(40),
            'registered_ip' => $request->ip(),
            'trial_expires_at' => now()->addMinutes((int) config('builder.trial.minutes')),
        ])->save();

        return $this->loginAs($request, $user);
    }

    private function loginAs(Request $request, User $user): JsonResponse
    {
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $minutesLeft = max(1, (int) ceil(now()->diffInSeconds($user->trial_expires_at) / 60));
        Cookie::queue(self::COOKIE, (string) $user->id, $minutesLeft);

        return ApiResponse::success(UserResource::make($user), ResultCode::TRIAL_STARTED);
    }

    private function trialFromCookie(Request $request): ?User
    {
        $id = $request->cookie(self::COOKIE);
        if (! is_string($id) || ! ctype_digit($id)) {
            return null;
        }

        return User::activeTrial()->find((int) $id);
    }

    private function ensureCanCreate(?string $ip): void
    {
        $createdFromIp = User::trial()
            ->where('registered_ip', $ip)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($createdFromIp >= config('builder.trial.max_per_ip_per_hour')) {
            throw new ApiException(ResultCode::TRIAL_IP_LIMIT);
        }

        if (User::activeTrial()->count() >= config('builder.trial.max_active')) {
            throw new ApiException(ResultCode::TRIAL_FULL);
        }
    }
}
