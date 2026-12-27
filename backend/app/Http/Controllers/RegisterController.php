<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Mail\RegistrationCodeMail;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/** 회원가입. 회원은 인증 코드를 맞게 넣은 뒤에 만들어요. (docs/policies/01-signup.md) */
class RegisterController extends Controller
{
    /** 가입을 시작한 브라우저인지 확인하려고 세션에 가입 대기 id 를 넣어둬요. */
    private const SESSION_KEY = 'registration.pending_id';

    private const HOUR_SECONDS = 3600;

    public function agreements(): JsonResponse
    {
        return ApiResponse::success(__('legal.agreements'));
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $this->throttleByIp($request);

        $data = $request->validated();
        $pending = PendingRegistration::firstWhere('email', $data['email']);

        if ($pending) {
            // 같은 이메일로 가입을 다시 시작하면 "다시 받기" 와 같은 제한을 적용해요.
            $this->ensureCanResend($pending);
        } else {
            $pending = new PendingRegistration([
                'email' => $data['email'],
                'send_count' => 1,
                'send_window_started_at' => now(),
            ]);
        }

        $pending->fill([
            'nickname' => $data['nickname'],
            'password' => Hash::make($data['password']),
            'ip' => $request->ip(),
        ]);

        $this->sendCode($pending);
        $request->session()->put(self::SESSION_KEY, $pending->id);

        return $this->codeSentResponse($pending);
    }

    public function resend(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email']]);
        $pending = $this->findPending($data['email']);

        $this->ensureCanResend($pending);
        $this->sendCode($pending);

        return $this->codeSentResponse($pending);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        $pending = $this->findPending($data['email']);
        $pending->verifyCode($data['code']);

        $user = $this->createUser($pending);
        $isSameBrowser = (int) $request->session()->get(self::SESSION_KEY) === $pending->id;
        $request->session()->forget(self::SESSION_KEY);

        if (! $isSameBrowser) {
            // 코드만 가로챈 사람의 브라우저에 로그인되지 않게, 다른 브라우저면 가입만 완료해요.
            return ApiResponse::success(['logged_in' => false], ResultCode::REGISTRATION_COMPLETED_LOGIN_REQUIRED);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return ApiResponse::success(UserResource::make($user), ResultCode::REGISTRATION_COMPLETED);
    }

    // ---------------------------------------------------------------

    /** 같은 IP 에서 가입 요청을 너무 많이 보내면 막아요. */
    private function throttleByIp(Request $request): void
    {
        $key = 'register:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('builder.auth.register_max_per_hour_per_ip'))) {
            $seconds = RateLimiter::availableIn($key);

            throw new ApiException(ResultCode::REGISTRATION_THROTTLED, headers: ['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($key, self::HOUR_SECONDS);
    }

    private function findPending(string $email): PendingRegistration
    {
        $pending = PendingRegistration::firstWhere('email', mb_strtolower(trim($email)));

        if (! $pending) {
            // 가입 대기가 없으면 (하루가 지나 지워졌거나 잘못된 이메일) 처음부터 다시 하도록 안내해요.
            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_EXPIRED);
        }

        return $pending;
    }

    /** 다시 받기 제한: 60초에 한 번, 1시간에 5번까지 */
    private function ensureCanResend(PendingRegistration $pending): void
    {
        $waitSeconds = $pending->resendWaitSeconds();

        if ($waitSeconds > 0) {
            throw new ApiException(ResultCode::VERIFICATION_RESEND_TOO_SOON, ['seconds' => $waitSeconds], headers: ['Retry-After' => (string) $waitSeconds]);
        }

        if ($pending->reachedSendLimit()) {
            throw new ApiException(ResultCode::VERIFICATION_SEND_LIMIT);
        }

        $pending->countSend();
    }

    private function sendCode(PendingRegistration $pending): void
    {
        $code = $pending->issueCode();
        $pending->save();

        Mail::to($pending->email)->send(new RegistrationCodeMail($code, $pending->codeTtlMinutes()));
    }

    private function codeSentResponse(PendingRegistration $pending): JsonResponse
    {
        return ApiResponse::success([
            'email' => $pending->email,
            'expires_in' => (int) config('builder.auth.code_ttl_minutes') * 60,
            'resend_after' => (int) config('builder.auth.resend_cooldown_seconds'),
        ], ResultCode::REGISTRATION_CODE_SENT, ['email' => $pending->email]);
    }

    private function createUser(PendingRegistration $pending): User
    {
        // 코드를 받는 사이에 같은 이메일로 가입이 끝났을 수도 있어요.
        if (User::where('email', $pending->email)->exists()) {
            $pending->delete();

            throw ApiException::forField('code', ResultCode::VERIFICATION_CODE_EXPIRED);
        }

        return DB::transaction(function () use ($pending) {
            $user = new User;
            // is_admin, registered_ip 는 fillable 이 아니라서 forceFill 로 넣어요. (가입 화면으로 관리자를 만들 수 없게)
            $user->forceFill([
                'email' => $pending->email,
                'nickname' => $pending->nickname,
                'password' => $pending->password, // 이미 해시예요. 'hashed' 캐스트는 해시를 다시 해시하지 않아요.
                'email_verified_at' => now(),
                'registered_ip' => $pending->ip,
            ])->save();

            $pending->delete();

            return $user;
        });
    }
}
