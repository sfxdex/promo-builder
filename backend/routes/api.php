<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthUserController;
use App\Http\Controllers\Api\BuilderOptionsController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PublicApplicationController;
use App\Http\Controllers\Api\PublicVisitController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\SectionTypeController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Middleware\EnsureTrialActive;
use Illuminate\Support\Facades\Route;

// 라우트 이름: 점(.)으로 구분한 snake_case (backend/AGENTS.md "코드 컨벤션")

// 관리자 API (로그인 필요)
Route::middleware(['auth:sanctum', EnsureTrialActive::class])->group(function () {
    Route::get('/me', [AuthUserController::class, 'show'])->name('me.show');
    Route::put('/me/password', [AuthUserController::class, 'updatePassword'])->name('me.password_update');
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard.show');
    Route::get('/section-types', [SectionTypeController::class, 'index'])->name('section_types.index');
    Route::get('/builder-options', [BuilderOptionsController::class, 'show'])->name('builder_options.show');
    Route::get('/uploads', [UploadController::class, 'index'])->name('uploads.index');
    Route::post('/uploads', [UploadController::class, 'store'])->name('uploads.store');

    Route::apiResource('pages', PageController::class);
    Route::post('/pages/{page}/duplicate', [PageController::class, 'duplicate'])->name('pages.duplicate');
    Route::post('/pages/{page}/publish', [PageController::class, 'publish'])->name('pages.publish');
    Route::post('/pages/{page}/unpublish', [PageController::class, 'unpublish'])->name('pages.unpublish');
    Route::post('/pages/{page}/preview', [PageController::class, 'preview'])->name('pages.preview');

    Route::scopeBindings()->group(function () {
        Route::post('/pages/{page}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::put('/pages/{page}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/pages/{page}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
        Route::post('/pages/{page}/sections/{section}/duplicate', [SectionController::class, 'duplicate'])->name('sections.duplicate');

        Route::get('/pages/{page}/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/pages/{page}/applications/export', [ApplicationController::class, 'export'])->name('applications.export');
        Route::patch('/pages/{page}/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');
        Route::delete('/pages/{page}/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
    });
    Route::put('/pages/{page}/sections-order', [SectionController::class, 'reorder'])->name('sections.reorder');

    Route::get('/pages/{page}/stats', [StatsController::class, 'show'])->name('stats.show');
});

// 공개 페이지에서 호출하는 API (로그인 없음)
Route::prefix('public')->group(function () {
    Route::post('/visits', [PublicVisitController::class, 'store'])->middleware('throttle:60,1')->name('public.visits.store');
    Route::post('/applications', [PublicApplicationController::class, 'store'])->middleware('throttle:10,1')->name('public.applications.store');
});
