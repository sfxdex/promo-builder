<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResultCode;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * API 요청에서 난 모든 예외를 ApiResponse 모양으로 바꿔요. (bootstrap/app.php 에서 등록)
 * 컨트롤러에서 try/catch 로 응답을 직접 만들지 않아도 돼요.
 */
final class ApiExceptionRenderer
{
    /** JSON 으로 응답해야 하는 요청인지. 공개 페이지(/p), 미리보기는 HTML 그대로예요. */
    public static function wantsJson(Request $request): bool
    {
        return $request->is('api/*', 'auth/*') || $request->expectsJson();
    }

    public static function render(Throwable $e): Response
    {
        return match (true) {
            $e instanceof ApiException => $e->render(),
            $e instanceof HttpResponseException => $e->getResponse(),
            $e instanceof ValidationException => ApiResponse::error(ResultCode::VALIDATION_FAILED, errors: $e->errors()),
            $e instanceof AuthenticationException => ApiResponse::error(ResultCode::UNAUTHENTICATED),
            // 404(모델 없음), 403(권한), 419(CSRF), 429(요청 제한) 등은 Laravel 이 HTTP 예외로 바꿔서 넘겨줘요.
            $e instanceof HttpExceptionInterface => ApiResponse::error(
                ResultCode::fromHttpStatus($e->getStatusCode()),
                headers: $e->getHeaders(),
            ),
            default => self::serverError($e),
        };
    }

    /** 예상 못 한 에러. 로그는 Laravel 이 따로 남겨요. 개발 중에만 원인을 같이 보여줘요. */
    private static function serverError(Throwable $e): Response
    {
        $response = ApiResponse::error(ResultCode::SERVER_ERROR);

        if (config('app.debug')) {
            $payload = $response->getData(true);
            $payload['debug'] = [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'at' => $e->getFile().':'.$e->getLine(),
            ];
            $response->setData($payload);
        }

        return $response;
    }
}
