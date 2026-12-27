<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class VideoThree extends SectionType
{
    public function key(): string
    {
        return 'video_three';
    }

    public function label(): string
    {
        return '영상 3단';
    }

    public function description(): string
    {
        return '유튜브 영상을 3개씩 나란히. 주소가 비어 있으면 COMING SOON 으로 보여요';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '영상', 'type' => 'list', 'max' => 9, 'fields' => [
                ['name' => 'youtube_url', 'label' => '유튜브 주소', 'type' => 'url'],
                ['name' => 'caption', 'label' => '영상 설명', 'type' => 'text'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '영상으로 확인하세요',
            'background_color' => '#111827',
            'items' => [
                ['youtube_url' => '', 'caption' => '첫 번째 영상'],
                ['youtube_url' => '', 'caption' => '두 번째 영상'],
                ['youtube_url' => '', 'caption' => '세 번째 영상'],
            ],
        ];
    }
}
