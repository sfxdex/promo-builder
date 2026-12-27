<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class CardGrid extends SectionType
{
    public function key(): string
    {
        return 'card_grid';
    }

    public function label(): string
    {
        return '카드 그리드';
    }

    public function description(): string
    {
        return '고민 카드, 혜택 박스, 후기처럼 같은 모양의 카드를 2~4열로 나열';
    }

    public function fields(): array
    {
        return [
            ['name' => 'eyebrow', 'label' => '작은 윗글', 'type' => 'text'],
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'columns', 'label' => '열 개수 (PC 기준)', 'type' => 'select', 'required' => true, 'options' => [
                ['value' => '2', 'label' => '2열'],
                ['value' => '3', 'label' => '3열'],
                ['value' => '4', 'label' => '4열'],
            ]],
            ['name' => 'image_style', 'label' => '카드 이미지 모양', 'type' => 'select', 'default' => 'icon', 'options' => [
                ['value' => 'icon', 'label' => '작은 아이콘 (56px)'],
                ['value' => 'photo', 'label' => '큰 사진 (카드 폭에 꽉 차게)'],
            ]],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '카드', 'type' => 'list', 'max' => 12, 'fields' => [
                ['name' => 'image', 'label' => '아이콘/이미지', 'type' => 'image', 'help' => '아이콘은 정사각형, 큰 사진은 가로 16:10 (예: 1600x1000)을 권장합니다.'],
                ['name' => 'image_alt', 'label' => '이미지 설명 (대체 텍스트)', 'type' => 'text', 'help' => '이미지를 볼 수 없는 분께 읽어 드리는 설명입니다. 예) 숙성 한우 스테이크'],
                ['name' => 'title', 'label' => '카드 제목', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => '카드 내용', 'type' => 'textarea'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'eyebrow' => '',
            'title' => '이런 고민을 해결해 드립니다',
            'columns' => '2',
            'image_style' => 'icon',
            'background_color' => '#f5f7fb',
            'items' => [
                ['image' => '', 'title' => '첫 번째 고민', 'description' => '내용을 입력하세요.'],
                ['image' => '', 'title' => '두 번째 고민', 'description' => '내용을 입력하세요.'],
            ],
        ];
    }
}
