<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class ImageSlider extends SectionType
{
    public function key(): string
    {
        return 'image_slider';
    }

    public function label(): string
    {
        return '이미지 슬라이더';
    }

    public function description(): string
    {
        return '사진 여러 장을 좌우로 넘겨 보기';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '이미지', 'type' => 'list', 'max' => 10, 'fields' => [
                ['name' => 'image', 'label' => '이미지', 'type' => 'image', 'required' => true, 'help' => '가로 16:9 (예: 1600x900)를 권장합니다. 비율이 다르면 가운데를 기준으로 채웁니다.'],
                ['name' => 'image_alt', 'label' => '이미지 설명 (대체 텍스트)', 'type' => 'text'],
                ['name' => 'caption', 'label' => '설명', 'type' => 'text'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '현장 사진',
            'background_color' => '#ffffff',
            'items' => [],
        ];
    }
}
