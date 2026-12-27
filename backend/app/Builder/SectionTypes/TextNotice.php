<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class TextNotice extends SectionType
{
    public function key(): string
    {
        return 'text_notice';
    }

    public function label(): string
    {
        return '안내 문구';
    }

    public function description(): string
    {
        return '유의사항, 이용 안내 같은 긴 글';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'text'],
            ['name' => 'body', 'label' => '내용 (줄바꿈 그대로 보여요)', 'type' => 'textarea', 'required' => true],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '꼭 확인해 주세요',
            'body' => "- 이벤트 기간: {기간}\n- 문의: {연락처}",
            'background_color' => '#f9fafb',
        ];
    }
}
