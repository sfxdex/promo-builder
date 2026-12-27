<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** 시간이 지난 체험판은 지우는 명령이 돌기 전이라도 바로 로그아웃시켜요. (docs/policies/05-trial-mode.md) */
class EnsureTrialActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isTrialExpired()) {
            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
            }

            throw new ApiException(ResultCode::TRIAL_EXPIRED);
        }

        return $next($request);
    }
}
