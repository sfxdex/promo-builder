<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SectionCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->page = Page::factory()->for($this->user)->create();
        Sanctum::actingAs($this->user);
    }

    public function test_에셋_목록과_입력_항목을_돌려준다(): void
    {
        $response = $this->getJson('/api/section-types')->assertOk();

        $mainBanner = collect($response->json('data'))->firstWhere('key', 'main_banner');

        $this->assertNotNull($mainBanner);
        $this->assertSame('메인 배너', $mainBanner['label']);
        $this->assertNotEmpty($mainBanner['fields']);
        $this->assertNotEmpty($mainBanner['default_content']);
    }

    public function test_내용_없이_추가하면_기본값으로_맨_아래에_붙는다(): void
    {
        Section::factory()->for($this->page)->create(['sort_order' => 1]);

        $this->postJson("/api/pages/{$this->page->id}/sections", ['type' => 'faq'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'faq')
            ->assertJsonPath('data.sort_order', 2)
            ->assertJsonPath('data.content.title', '자주 묻는 질문');
    }

    public function test_없는_에셋은_추가할_수_없다(): void
    {
        $this->postJson("/api/pages/{$this->page->id}/sections", ['type' => 'not_exists'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }

    public function test_에셋_규칙에_맞지_않는_내용은_저장되지_않는다(): void
    {
        // 메인 배너는 제목이 필수
        $this->postJson("/api/pages/{$this->page->id}/sections", [
            'type' => 'main_banner',
            'content' => ['title' => ''],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.title');
    }

    public function test_섹션_내용을_수정한다(): void
    {
        $section = Section::factory()->for($this->page)->create();

        $this->putJson("/api/pages/{$this->page->id}/sections/{$section->id}", [
            'content' => ['title' => '새 제목', 'body' => '새 내용', 'background_color' => '#000000'],
            'is_visible' => false,
        ])->assertOk()
            ->assertJsonPath('data.content.body', '새 내용')
            ->assertJsonPath('data.is_visible', false);
    }

    public function test_색상_형식이_틀리면_저장되지_않는다(): void
    {
        $section = Section::factory()->for($this->page)->create();

        $this->putJson("/api/pages/{$this->page->id}/sections/{$section->id}", [
            'content' => ['body' => '내용', 'background_color' => 'red'],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.background_color');
    }

    public function test_리스트_안쪽_항목도_검사한다(): void
    {
        $section = Section::factory()->for($this->page)->create(['type' => 'faq', 'content' => ['title' => 'Q', 'items' => []]]);

        $this->putJson("/api/pages/{$this->page->id}/sections/{$section->id}", [
            'content' => ['title' => 'FAQ', 'items' => [['question' => '질문만 있고 답변 없음']]],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.items.0.answer');
    }

    public function test_다른_페이지의_섹션은_이_주소로_고칠_수_없다(): void
    {
        $otherSection = Section::factory()->create(); // 다른 페이지 소속

        $this->putJson("/api/pages/{$this->page->id}/sections/{$otherSection->id}", [
            'content' => ['body' => 'x'],
        ])->assertNotFound();
    }

    public function test_다른_사람_페이지에는_섹션을_추가할_수_없다(): void
    {
        $otherPage = Page::factory()->create();

        $this->postJson("/api/pages/{$otherPage->id}/sections", ['type' => 'faq'])
            ->assertForbidden();
    }

    public function test_섹션을_지운다(): void
    {
        $section = Section::factory()->for($this->page)->create();

        $this->deleteJson("/api/pages/{$this->page->id}/sections/{$section->id}")
            ->assertOk()
            ->assertJsonPath('code', ResultCode::SECTION_DELETED->value);

        $this->assertModelMissing($section);
    }

    public function test_섹션_순서를_바꾼다(): void
    {
        $first = Section::factory()->for($this->page)->create(['sort_order' => 1]);
        $second = Section::factory()->for($this->page)->create(['sort_order' => 2]);
        $third = Section::factory()->for($this->page)->create(['sort_order' => 3]);

        $this->putJson("/api/pages/{$this->page->id}/sections-order", [
            'ids' => [$third->id, $first->id, $second->id],
        ])->assertOk()->assertJsonPath('data.0.id', $third->id);

        $this->assertSame(1, $third->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(3, $second->fresh()->sort_order);
    }

    public function test_순서_바꾸기에_빠진_섹션이_있으면_실패한다(): void
    {
        $first = Section::factory()->for($this->page)->create(['sort_order' => 1]);
        Section::factory()->for($this->page)->create(['sort_order' => 2]);

        $this->putJson("/api/pages/{$this->page->id}/sections-order", [
            'ids' => [$first->id],
        ])->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::SECTION_ORDER_MISMATCH->value);
    }

    public function test_신청_폼_추가_질문은_10개까지만_만들_수_있다(): void
    {
        $questions = array_fill(0, 11, ['label' => '질문', 'type' => 'short_text', 'required' => '0', 'options' => '']);

        $this->postJson("/api/pages/{$this->page->id}/sections", [
            'type' => 'apply_form',
            'content' => ['title' => '신청', 'button_text' => '신청', 'privacy_text' => '안내', 'questions' => $questions],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.questions');
    }

    public function test_고르기_질문은_선택지가_있어야_한다(): void
    {
        $this->postJson("/api/pages/{$this->page->id}/sections", [
            'type' => 'apply_form',
            'content' => [
                'title' => '신청',
                'button_text' => '신청',
                'privacy_text' => '안내',
                'questions' => [['label' => '코스', 'type' => 'single_choice', 'required' => '1', 'options' => '']],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.questions.0.options');
    }

    public function test_섹션을_복제하면_바로_아래에_같은_내용으로_붙는다(): void
    {
        $first = Section::factory()->for($this->page)->create(['sort_order' => 1, 'content' => ['title' => '첫째', 'body' => '내용']]);
        $second = Section::factory()->for($this->page)->create(['sort_order' => 2]);

        $response = $this->postJson("/api/pages/{$this->page->id}/sections/{$first->id}/duplicate")
            ->assertCreated()
            ->assertJsonPath('code', ResultCode::SECTION_DUPLICATED->value)
            ->assertJsonPath('data.content.title', '첫째')
            ->assertJsonPath('data.sort_order', 2);

        $this->assertNotSame($first->id, $response->json('data.id'));
        $this->assertSame(3, $second->fresh()->sort_order); // 아래 섹션은 한 칸 밀려요
    }

    public function test_신청폼은_페이지에_하나만_추가할_수_있다(): void
    {
        $this->postJson("/api/pages/{$this->page->id}/sections", ['type' => 'apply_form'])->assertCreated();

        $this->postJson("/api/pages/{$this->page->id}/sections", ['type' => 'apply_form'])
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::APPLY_FORM_ALREADY_EXISTS->value);

        $this->assertSame(1, $this->page->sections()->where('type', 'apply_form')->count());
    }

    public function test_신청폼은_복제할_수_없다(): void
    {
        $form = Section::factory()->for($this->page)->create(['type' => 'apply_form', 'sort_order' => 1]);

        $this->postJson("/api/pages/{$this->page->id}/sections/{$form->id}/duplicate")
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::APPLY_FORM_ALREADY_EXISTS->value);
    }

    public function test_다른_사람_섹션은_복제할_수_없다(): void
    {
        $other = Section::factory()->create();

        $this->postJson("/api/pages/{$other->page_id}/sections/{$other->id}/duplicate")->assertForbidden();
    }

    public function test_버튼_링크와_이미지_주소는_허용된_형식만_저장된다(): void
    {
        $section = Section::factory()->for($this->page)->create(['type' => 'main_banner', 'content' => ['title' => '배너']]);
        $url = "/api/pages/{$this->page->id}/sections/{$section->id}";

        $this->putJson($url, ['content' => ['title' => '배너', 'button_link' => 'ftp://example.com']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.button_link' => __('validation.link_url')]);

        $this->putJson($url, ['content' => ['title' => '배너', 'background_image' => '//evil.example.com/a.jpg']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.background_image' => __('validation.image_url')]);

        $this->putJson($url, ['content' => ['title' => '배너', 'background_image' => 'http://example.com/a.jpg']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.background_image' => __('validation.image_url')]);

        $this->putJson($url, ['content' => ['title' => '배너', 'button_link' => '#신청', 'background_image' => '/storage/a.jpg']])
            ->assertOk();
    }
}
