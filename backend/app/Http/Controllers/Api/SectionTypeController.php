<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Builder\SectionTypeRegistry;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class SectionTypeController extends Controller
{
    /** 관리자 화면에서 고를 수 있는 에셋 목록과 입력 항목 정의 */
    public function index(SectionTypeRegistry $registry): JsonResponse
    {
        $types = [];

        foreach ($registry->all() as $type) {
            $types[] = $type->toArray();
        }

        return ApiResponse::success($types);
    }
}
