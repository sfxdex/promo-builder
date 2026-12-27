<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

class MainBanner extends SectionType
{
    public function key(): string
    {
        return 'main_banner';
    }

    public function label(): string
    {
        return '메인 배너';
    }

    public function description(): string
    {
        return '배경 이미지 위에 큰 제목, 버튼, 숫자 강조를 올리는 첫 화면';
    }

    public function fields(): array
    {
        return [
            ['name' => 'background_image', 'label' => '배경 이미지', 'type' => 'image', 'help' => '가로 1920px 이상을 권장합니다. 글자가 잘 보이도록 어두운 이미지를 권장합니다.'],
            ['name' => 'background_color', 'label' => '배경색 (이미지가 없을 때)', 'type' => 'color'],
            ['name' => 'eyebrow', 'label' => '작은 윗글', 'type' => 'text'],
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea', 'required' => true],
            ['name' => 'subtitle', 'label' => '설명', 'type' => 'textarea'],
            ['name' => 'button_text', 'label' => '버튼 문구', 'type' => 'text'],
            ['name' => 'button_link', 'label' => '버튼 링크 (#신청 또는 #apply 를 쓰면 같은 페이지의 신청 폼으로 이동)', 'type' => 'url'],
            ['name' => 'stats', 'label' => '숫자 강조', 'type' => 'list', 'max' => 4, 'fields' => [
                ['name' => 'value', 'label' => '숫자', 'type' => 'text', 'required' => true],
                ['name' => 'label', 'label' => '설명', 'type' => 'text'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'background_image' => '',
            'background_color' => '#0b2a6b',
            'eyebrow' => '{기간} 한정 이벤트',
            'title' => '여기에 메인 제목을 입력하세요',
            'subtitle' => '이벤트를 한 줄로 설명해 주세요.',
            'button_text' => '지금 신청하기',
            'button_link' => '#apply',
            'stats' => [],
        ];
    }
}
