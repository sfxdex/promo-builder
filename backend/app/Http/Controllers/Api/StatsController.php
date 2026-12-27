<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Page;
use App\Services\PageStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StatsController extends Controller
{
    public function show(Request $request, Page $page, PageStatsService $stats): JsonResponse
    {
        Gate::authorize('view', $page);

        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        return ApiResponse::success($stats->forPage($page, (int) ($data['days'] ?? 14)));
    }
}
