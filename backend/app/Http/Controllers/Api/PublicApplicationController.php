<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Builder\ApplyFormQuestions;
use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Page;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class PublicApplicationController extends Controller
{
    /** 공개 페이지의 신청 폼 제출 */
    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $page = Page::where('slug', mb_strtolower($data['slug']))
            ->publiclyVisible()
            ->firstOrFail();

        if ($page->hasNotStarted() || $page->hasEnded()) {
            throw new ApiException(ResultCode::APPLICATION_PERIOD_CLOSED);
        }

        $phoneHash = Application::hashPhone($data['phone']);

        $alreadyApplied = Application::where('page_id', $page->id)
            ->where('phone_hash', $phoneHash)
            ->exists();

        if ($alreadyApplied) {
            // 신청 폼이 휴대폰 번호 칸에 바로 보여줄 수 있게 phone 에러로 붙여요.
            throw ApiException::forField('phone', ResultCode::DUPLICATE_APPLICATION);
        }

        // 같은 번호가 동시에 들어오면 위 확인을 둘 다 통과할 수 있어요. 최종 판단은 DB 유니크 제약이에요.
        try {
            Application::create([
                'page_id' => $page->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'phone_hash' => $phoneHash,
                'utm_source' => $data['utm_source'] ?? null,
                'answers' => ApplyFormQuestions::answers($request->questions(), $data['answers'] ?? []) ?: null,
                'agreed_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ApiException::forField('phone', ResultCode::DUPLICATE_APPLICATION);
        }

        return ApiResponse::success(code: ResultCode::APPLICATION_RECEIVED);
    }
}
