<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Builder\PageRenderer;
use App\Models\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PreviewController extends Controller
{
    /** 관리자 미리보기: 발행 전 작성 중인 내용 그대로 보여줘요. 캐시하지 않아요. */
    public function show(Page $page, PageRenderer $renderer): Response
    {
        Gate::authorize('view', $page);

        return response($renderer->renderPreview($page))
            ->header('Cache-Control', 'no-store');
    }
}
