<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ResultCode;

/** 공개 페이지 스크립트(page.js)가 쓰는 문구. 페이지에 window.PB_MESSAGES 로 심어줘요. */
final class ClientMessages
{
    public static function forPublicPage(): array
    {
        return [
            'name_required' => __('validation.custom.name.required'),
            'phone_required' => __('validation.custom.phone.required'),
            'agree_required' => __('validation.custom.agree.accepted'),
            // 추가 질문을 비웠을 때. 서버 검증 문구와 같은 문장을 쓰고, page.js 가 :attribute 를 질문 이름으로 바꿔요.
            'question_required' => (string) data_get(__('validation.custom'), ['answers.*', 'required'], ''),
            'preview_not_saved' => __('builder.client.preview_not_saved'),
            'network_error' => __('builder.client.network_error'),
            'slide_label' => __('builder.client.slide_label'),
            'server_error' => ResultCode::SERVER_ERROR->message(),
        ];
    }
}
