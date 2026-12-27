<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class PeopleGrid extends SectionType
{
    public function key(): string
    {
        return 'people_grid';
    }

    public function label(): string
    {
        return '인물 그리드';
    }

    public function description(): string
    {
        return '강사, 직원, 스태프 사진과 이름을 나열';
    }

    public function fields(): array
    {
        return [
            ['name' => 'eyebrow', 'label' => '작은 윗글', 'type' => 'text'],
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '인물', 'type' => 'list', 'max' => 24, 'fields' => [
                ['name' => 'photo', 'label' => '사진', 'type' => 'image', 'help' => '정사각형 사진을 권장합니다.'],
                ['name' => 'name', 'label' => '이름', 'type' => 'text', 'required' => true],
                ['name' => 'role', 'label' => '역할/과목', 'type' => 'text'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'eyebrow' => '',
            'title' => '함께하는 사람들',
            'background_color' => '#ffffff',
            'items' => [
                ['photo' => '', 'name' => '홍길동', 'role' => '대표'],
            ],
        ];
    }
}
