<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class Faq extends SectionType
{
    public function key(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return '자주 묻는 질문';
    }

    public function description(): string
    {
        return '질문을 누르면 답변이 펼쳐지는 목록';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'text'],
            ['name' => 'items', 'label' => '질문', 'type' => 'list', 'max' => 30, 'fields' => [
                ['name' => 'question', 'label' => '질문', 'type' => 'text', 'required' => true],
                ['name' => 'answer', 'label' => '답변', 'type' => 'textarea', 'required' => true],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '자주 묻는 질문',
            'items' => [
                ['question' => '질문을 입력하세요', 'answer' => '답변을 입력하세요'],
            ],
        ];
    }
}
