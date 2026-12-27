<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** 관리자 첫 화면: 내 모든 페이지를 합친 숫자 */
    public function show(Request $request, DashboardService $dashboard): JsonResponse
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        return ApiResponse::success(
            $dashboard->forUser($request->user(), (int) ($data['days'] ?? 14))
        );
    }
}
