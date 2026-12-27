<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 관리자가 신청 한 건의 처리 상태나 메모를 바꿀 때.
 * 이름, 전화번호, 답변은 신청한 사람이 보낸 그대로 두고 바꾸지 않아요.
 */
class UpdateApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 본인 페이지인지는 컨트롤러에서 Gate 로 확인해요.
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::in(array_keys(config('builder.application_statuses')))],
            'memo' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
