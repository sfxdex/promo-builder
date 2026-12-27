<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

/** 상세페이지 통이미지처럼 한 장을 자르지 않고 원본 비율 그대로 보여 주는 섹션 */
class SingleImage extends SectionType
{
    public function key(): string
    {
        return 'single_image';
    }

    public function label(): string
    {
        return '단독 이미지';
    }

    public function description(): string
    {
        return '상세페이지 통이미지나 포스터를 자르지 않고 원본 비율 그대로 보여 줍니다';
    }

    public function fields(): array
    {
        return [
            ['name' => 'image', 'label' => '이미지', 'type' => 'image', 'help' => '가로 860~1000px을 권장합니다. 모바일에서는 화면 폭에 맞춰 줄어드니 글자는 크게 넣어 주세요.'],
            ['name' => 'mobile_image', 'label' => '모바일 이미지 (선택)', 'type' => 'image', 'help' => '휴대폰 화면에서 대신 보여 줍니다. 비우면 위 이미지를 줄여서 보여 줍니다.'],
            ['name' => 'image_alt', 'label' => '이미지 설명 (대체 텍스트)', 'type' => 'text', 'help' => '이미지 속 핵심 문구를 적어 주세요. 예) 1월 한정 첫 달 수강료 20% 할인'],
            ['name' => 'width', 'label' => '너비', 'type' => 'select', 'default' => 'detail', 'options' => [
                ['value' => 'detail', 'label' => '상세페이지 폭 (최대 860px)'],
                ['value' => 'content', 'label' => '본문 폭 (최대 1080px)'],
                ['value' => 'full', 'label' => '화면 꽉 차게 (가로 1920px 이상 권장)'],
            ]],
            ['name' => 'spacing', 'label' => '위아래 여백', 'type' => 'select', 'default' => 'normal', 'options' => [
                ['value' => 'normal', 'label' => '있음'],
                ['value' => 'none', 'label' => '없음 (이미지끼리 이어 붙이기)'],
            ]],
            ['name' => 'link', 'label' => '누르면 이동할 링크 (선택, #신청 을 쓰면 신청 폼으로 이동)', 'type' => 'url'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'image' => '',
            'mobile_image' => '',
            'image_alt' => '',
            'width' => 'detail',
            'spacing' => 'normal',
            'link' => '',
            'background_color' => '#ffffff',
        ];
    }
}
