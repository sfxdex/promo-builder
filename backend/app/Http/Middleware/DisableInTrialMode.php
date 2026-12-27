<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 체험판 모드에서는 회원가입, 비밀번호 찾기처럼 정식 서비스용 기능을 없는 주소처럼 막아요. */
class DisableInTrialMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('builder.trial.enabled')) {
            throw new ApiException(ResultCode::NOT_FOUND);
        }

        return $next($request);
    }
}
