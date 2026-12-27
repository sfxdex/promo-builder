<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Enums\ResultCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 모든 JSON 응답을 만드는 한 곳. body 는 { code, message, data, errors } (backend/AGENTS.md "응답 규칙")
 */
final class ApiResponse
{
    public static function success(mixed $data = null, ResultCode $code = ResultCode::OK, array $args = []): JsonResponse
    {
        return self::make($code, $data, null, $args);
    }

    /**
     * 목록을 페이지 단위로 내려줄 때. data = { items: [...], pagination: {...} }
     *
     * @param  class-string<JsonResource>  $resource  항목 하나를 내보낼 Resource
     */
    public static function paginated(LengthAwarePaginator $paginator, string $resource, ResultCode $code = ResultCode::OK): JsonResponse
    {
        return self::success([
            'items' => $resource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], $code);
    }

    public static function error(ResultCode $code, array $args = [], ?array $errors = null, array $headers = []): JsonResponse
    {
        return self::make($code, null, $errors, $args, $headers);
    }

    private static function make(ResultCode $code, mixed $data, ?array $errors, array $args, array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'code' => $code->value,
            'message' => $code->message($args),
            'data' => $data,
            'errors' => $errors,
        ], $code->status(), $headers);
    }
}
