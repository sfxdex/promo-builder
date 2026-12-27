<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ResultCode;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** 컨트롤러에서 던지면 ApiResponse 모양으로 바뀌는 예외. 예) throw new ApiException(ResultCode::NOT_FOUND) */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $args  문구 안의 :값 치환
     * @param  array<string, string[]>|null  $errors  입력칸별 에러 (화면에서 칸 아래에 보여줄 때)
     * @param  array<string, string>  $headers  Retry-After 같은 응답 헤더
     */
    public function __construct(
        public readonly ResultCode $resultCode,
        public readonly array $args = [],
        public readonly ?array $errors = null,
        public readonly array $headers = [],
    ) {
        parent::__construct($resultCode->value);
    }

    /** 입력칸 하나에 이 결과 문구를 에러로 붙여서 던질 때 */
    public static function forField(string $field, ResultCode $code, array $args = []): self
    {
        return new self($code, $args, [$field => [$code->message($args)]]);
    }

    public function render(): JsonResponse
    {
        return ApiResponse::error($this->resultCode, $this->args, $this->errors, $this->headers);
    }
}
