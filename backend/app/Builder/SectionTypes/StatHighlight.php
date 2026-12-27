<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class StatHighlight extends SectionType
{
    public function key(): string
    {
        return 'stat_highlight';
    }

    public function label(): string
    {
        return '숫자 강조';
    }

    public function description(): string
    {
        return '49%, 475명 같은 큰 숫자로 성과를 강조';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'description', 'label' => '설명', 'type' => 'textarea'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '숫자', 'type' => 'list', 'max' => 6, 'fields' => [
                ['name' => 'value', 'label' => '숫자', 'type' => 'text', 'required' => true],
                ['name' => 'label', 'label' => '설명', 'type' => 'text'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '숫자로 증명합니다',
            'description' => '',
            'background_color' => '#ffffff',
            'items' => [
                ['value' => '49%', 'label' => '재방문율'],
                ['value' => '475명', 'label' => '누적 참여'],
            ],
        ];
    }
}
