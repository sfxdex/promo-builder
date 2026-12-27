<?php

declare(strict_types=1);

use App\Exceptions\ApiException;
use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 같은 도메인의 관리자 화면(Vue)에서 오는 API 요청은 세션 쿠키로 로그인 확인 (Sanctum)
        $middleware->statefulApi();

        // 모든 응답에 기본 보안 헤더 (nosniff, SAMEORIGIN 등)
        $middleware->append(SecurityHeaders::class);

        // 공개 페이지에서 보내는 방문 기록, 신청은 로그인과 상관없으니 CSRF 검사에서 빼요.
        $middleware->validateCsrfTokens(except: [
            'api/public/*',
        ]);

        // 로그인 안 된 상태로 미리보기 같은 웹 페이지에 들어오면 관리자 로그인 화면으로
        $middleware->redirectGuestsTo('/admin/login');

        // 프록시 헤더(X-Forwarded-For)는 믿지 않아요. 실제 IP 는 nginx 가 REMOTE_ADDR 로 넘겨요.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API 요청에서 난 에러는 모두 같은 응답 모양으로 (app/Exceptions/ApiExceptionRenderer.php)
        // ApiException 은 "중복 신청" 같은 정상적인 업무 결과라 에러 로그에 남기지 않아요.
        $exceptions->dontReport(ApiException::class);

        $exceptions->shouldRenderJsonWhen(fn (Request $request) => ApiExceptionRenderer::wantsJson($request));

        $exceptions->render(function (Throwable $e, Request $request) {
            return ApiExceptionRenderer::wantsJson($request) ? ApiExceptionRenderer::render($e) : null;
        });
    })->create();
