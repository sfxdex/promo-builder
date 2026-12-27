<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

use App\Builder\ApplyFormQuestions;

class ApplyForm extends SectionType
{
    public const KEY = 'apply_form';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return '신청 폼';
    }

    public function description(): string
    {
        return __('legal.apply_form.section_description');
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'text', 'required' => true],
            ['name' => 'description', 'label' => '설명', 'type' => 'textarea'],
            ['name' => 'button_text', 'label' => '버튼 문구', 'type' => 'text', 'required' => true],
            ['name' => 'privacy_text', 'label' => __('legal.apply_form.privacy_field_label'), 'type' => 'textarea', 'required' => true],
            ['name' => 'success_message', 'label' => '신청 완료 메시지', 'type' => 'text'],
            [
                'name' => 'questions',
                'label' => '추가 질문',
                'type' => 'list',
                'max' => ApplyFormQuestions::MAX_QUESTIONS,
                'help' => '이름, 휴대폰 번호 말고 더 받고 싶은 내용 (예: 희망 날짜, 인원, 주소). 최대 10개',
                'fields' => [
                    ['name' => 'label', 'label' => '질문', 'type' => 'text', 'required' => true],
                    [
                        'name' => 'type',
                        'label' => '답변 종류',
                        'type' => 'select',
                        'default' => 'short_text',
                        'options' => [
                            ['value' => 'short_text', 'label' => '짧은 글'],
                            ['value' => 'long_text', 'label' => '긴 글'],
                            ['value' => 'number', 'label' => '숫자'],
                            ['value' => 'date', 'label' => '날짜'],
                            ['value' => 'single_choice', 'label' => '하나 고르기'],
                            ['value' => 'multi_choice', 'label' => '여러 개 고르기'],
                        ],
                    ],
                    [
                        'name' => 'required',
                        'label' => '필수 응답 여부',
                        'type' => 'select',
                        'default' => '0',
                        'options' => [
                            ['value' => '0', 'label' => '선택 (비워 두어도 됩니다)'],
                            ['value' => '1', 'label' => '필수'],
                        ],
                    ],
                    ['name' => 'options', 'label' => '선택지', 'type' => 'textarea', 'help' => '고르기 종류일 때만. 한 줄에 하나씩 써 주세요.'],
                ],
            ],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
        ];
    }

    /** 고르기 종류의 질문은 선택지가 꼭 있어야 해요. */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'content.questions.*.options' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:content.questions.*.type,'.implode(',', ApplyFormQuestions::CHOICE_TYPES),
            ],
        ]);
    }

    public function defaultContent(): array
    {
        return [
            'title' => '이벤트 신청',
            'description' => '이름과 연락처를 남겨주시면 안내해 드립니다.',
            'button_text' => '신청하기',
            'privacy_text' => __('legal.apply_form.default_privacy_text'),
            'success_message' => '신청이 완료되었습니다. 곧 연락드리겠습니다.',
            'questions' => [],
            'background_color' => '#eef3ff',
        ];
    }
}
