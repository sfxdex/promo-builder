<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Builder\ApplyFormQuestions;
use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    /** @var array<int, array{label: string, type: string, required: bool, options: array<int, string>}>|null */
    private ?array $questions = null;

    public function authorize(): bool
    {
        return true;
    }

    /** 검사 전에 전화번호를 숫자만 남겨요. 010-1234-5678 -> 01012345678 */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge([
                'phone' => preg_replace('/[^0-9]/', '', $this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'regex:/^01[0-9]{8,9}$/'],
            'agree' => ['accepted'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            // 추가 질문은 발행된 신청 폼의 질문 목록으로 그때그때 규칙을 만들어요.
            ...ApplyFormQuestions::rules($this->questions()),
        ];
    }

    /** 에러 문구에 질문 이름을 넣어요. 예) "인원 항목을 입력해 주세요." (문구는 lang/ko/validation.php) */
    public function attributes(): array
    {
        return ApplyFormQuestions::attributes($this->questions());
    }

    /**
     * 신청하려는 페이지의 발행된 질문 목록.
     * 페이지가 없으면 빈 목록이고, 없는 페이지는 컨트롤러가 404 로 응답해요.
     *
     * @return array<int, array{label: string, type: string, required: bool, options: array<int, string>}>
     */
    public function questions(): array
    {
        if ($this->questions === null) {
            $page = is_string($this->input('slug'))
                ? Page::where('slug', mb_strtolower($this->input('slug')))->where('status', Page::STATUS_PUBLISHED)->first()
                : null;

            $this->questions = $page ? ApplyFormQuestions::fromPublishedPage($page) : [];
        }

        return $this->questions;
    }
}
