<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Mail\PasswordChangedMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthUserController extends Controller
{
    /** 현재 로그인한 사용자 */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(UserResource::make($request->user()));
    }

    /** 지금 기기는 로그인 유지, 다른 기기는 다음 요청에서 로그아웃돼요. (docs/policies/03-password.md) */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isTrial()) {
            throw new ApiException(ResultCode::FORBIDDEN);
        }

        if (! Hash::check($request->input('current_password'), $user->password)) {
            throw ApiException::forField('current_password', ResultCode::CURRENT_PASSWORD_MISMATCH);
        }

        $user->forceFill(['password' => $request->input('password')])->save();
        Mail::to($user->email)->send(new PasswordChangedMail);

        return ApiResponse::success(code: ResultCode::PASSWORD_CHANGED);
    }
}
