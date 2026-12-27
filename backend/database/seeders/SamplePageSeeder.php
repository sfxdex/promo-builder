<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Builder\PageRenderer;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 처음 화면을 열었을 때 바로 볼 수 있는 예시 프로모션 페이지.
 * 아침에 본 학원 프로모션 예시와 비슷한 구성으로 만들었어요.
 */
class SamplePageSeeder extends Seeder
{
    public function run(User $user, PageRenderer $renderer): void
    {
        if (Page::where('slug', 'sample-event')->exists()) {
            return;
        }

        $page = Page::create([
            'user_id' => $user->id,
            'title' => '신년 맞이 등록 이벤트',
            'slug' => 'sample-event',
            'status' => Page::STATUS_DRAFT,
            'variables' => [
                ['key' => '기간', 'value' => '1월 2일 ~ 1월 31일'],
                ['key' => '연락처', 'value' => '010-0000-0000'],
            ],
        ]);

        $sections = [
            ['main_banner', [
                'background_image' => '',
                'background_color' => '#0b2a6b',
                'eyebrow' => '{기간} 한정',
                'title' => "새해의 시작은\n여기서 함께해요",
                'subtitle' => '등록하신 모든 분께 첫 달 수강료 20% 할인',
                'button_text' => '지금 신청하기',
                'button_link' => '#apply',
                'stats' => [
                    ['value' => '475명', 'label' => '작년 등록 인원'],
                    ['value' => '49%', 'label' => '재등록률'],
                ],
            ]],
            ['card_grid', [
                'eyebrow' => '이런 분께 추천해요',
                'title' => '혼자 하려니 막막하셨죠?',
                'columns' => '2',
                'background_color' => '#f5f7fb',
                'items' => [
                    ['image' => '', 'title' => '어디서부터 시작할지 모르겠어요', 'description' => '수준 진단부터 함께 시작해요.'],
                    ['image' => '', 'title' => '작심삼일이 걱정돼요', 'description' => '매주 진도 체크로 끝까지 챙겨드려요.'],
                    ['image' => '', 'title' => '시간이 많지 않아요', 'description' => '평일 저녁, 주말반 중에 고를 수 있어요.'],
                    ['image' => '', 'title' => '비용이 부담돼요', 'description' => '이벤트 기간에는 20% 할인돼요.'],
                ],
            ]],
            ['stat_highlight', [
                'title' => '숫자로 보여드릴게요',
                'description' => '작년 한 해 동안의 기록이에요.',
                'background_color' => '#ffffff',
                'items' => [
                    ['value' => '475명', 'label' => '누적 등록'],
                    ['value' => '49%', 'label' => '재등록률'],
                    ['value' => '4.8점', 'label' => '만족도'],
                ],
            ]],
            ['people_grid', [
                'eyebrow' => '함께하는 사람들',
                'title' => '선생님을 소개합니다',
                'background_color' => '#ffffff',
                'items' => [
                    ['photo' => '', 'name' => '김하나', 'role' => '대표'],
                    ['photo' => '', 'name' => '이둘', 'role' => '평일반'],
                    ['photo' => '', 'name' => '박셋', 'role' => '주말반'],
                ],
            ]],
            ['video_three', [
                'title' => '수업 분위기를 영상으로 확인하세요',
                'background_color' => '#111827',
                'items' => [
                    ['youtube_url' => '', 'caption' => '수업 미리보기'],
                    ['youtube_url' => '', 'caption' => '수강생 인터뷰'],
                    ['youtube_url' => '', 'caption' => '공간 소개'],
                ],
            ]],
            ['apply_form', [
                'title' => '이벤트 신청',
                'description' => '이름과 연락처를 남겨주시면 순서대로 연락드려요.',
                'button_text' => '신청하기',
                'privacy_text' => __('legal.apply_form.default_privacy_text'),
                'success_message' => '신청이 완료되었습니다. 곧 연락드리겠습니다.',
                'background_color' => '#eef3ff',
            ]],
            ['faq', [
                'title' => '자주 묻는 질문',
                'items' => [
                    ['question' => '할인은 언제까지인가요?', 'answer' => '{기간} 동안 신청하신 분께 적용돼요.'],
                    ['question' => '환불이 되나요?', 'answer' => '첫 수업 전까지는 전액 환불돼요.'],
                ],
            ]],
            ['text_notice', [
                'title' => '꼭 확인해 주세요',
                'body' => "- 이벤트 기간: {기간}\n- 문의: {연락처}\n- 다른 할인과 중복 적용되지 않아요.",
                'background_color' => '#f9fafb',
            ]],
        ];

        foreach ($sections as $index => [$type, $content]) {
            $page->sections()->create([
                'type' => $type,
                'content' => $content,
                'sort_order' => $index + 1,
                'is_visible' => true,
            ]);
        }

        $page->update([
            'status' => Page::STATUS_PUBLISHED,
            'published_snapshot' => $renderer->makeSnapshot($page),
            'published_at' => now(),
        ]);
    }
}
