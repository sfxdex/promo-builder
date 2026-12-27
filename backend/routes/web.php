<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\TrialController;
use App\Http\Middleware\DisableInTrialMode;
use App\Http\Middleware\EnsureTrialActive;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// 로그인/로그아웃 (세션 쿠키 방식, Sanctum SPA 인증)
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth')->name('auth.logout');

// 회원가입 (docs/policies/01-signup.md). 가입 직후 로그인하려면 세션이 필요해서 로그인과 같은 web 라우트에 둬요.
// 체험판 모드(docs/policies/05-trial-mode.md)에서는 회원가입과 비밀번호 찾기를 막아요.
Route::middleware(DisableInTrialMode::class)->group(function () {
    Route::get('/auth/register/agreements', [RegisterController::class, 'agreements'])->name('auth.register_agreements');
    Route::post('/auth/register', [RegisterController::class, 'register'])->name('auth.register');
    Route::post('/auth/register/resend', [RegisterController::class, 'resend'])->name('auth.register_resend');
    Route::post('/auth/register/verify', [RegisterController::class, 'verify'])->name('auth.register_verify');

    // 비밀번호 찾기 (docs/policies/03-password.md)
    Route::post('/auth/password/forgot', [PasswordResetController::class, 'forgot'])->name('auth.password_forgot');
    Route::post('/auth/password/reset', [PasswordResetController::class, 'reset'])->name('auth.password_reset');
});

// 체험판 (docs/policies/05-trial-mode.md). 로그인처럼 세션을 써서 web 라우트에 둬요.
Route::get('/auth/trial', [TrialController::class, 'show'])->name('auth.trial_show');
Route::post('/auth/trial/start', [TrialController::class, 'start'])->middleware('throttle:10,1')->name('auth.trial_start');

// 관리자 미리보기 (로그인 필요)
Route::get('/preview/pages/{page}', [PreviewController::class, 'show'])->middleware(['auth', EnsureTrialActive::class])->name('preview.show');

// 공개 프로모션 페이지
// 공개 페이지는 세션·CSRF 쿠키를 만들지 않아요. CSRF 미들웨어는 Laravel 13 에서 PreventRequestForgery 로 이름이 바뀌어 둘 다 빼요.
Route::get('/p/{slug}', [PublicPageController::class, 'show'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, ValidateCsrfToken::class])
    ->name('public_pages.show');
