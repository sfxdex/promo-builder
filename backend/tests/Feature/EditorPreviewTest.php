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

/**
 * 에디터의 저장 전 미리보기 (POST /api/pages/{page}/preview)
 * 화면에 보이는 상태를 보내면 DB 는 그대로 두고 HTML 만 그려서 돌려줘요.
 */
class EditorPreviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Page $page;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->page = Page::factory()->for($this->user)->create(['title' => '저장된 제목']);
        $this->section = Section::factory()->for($this->page)->create([
            'content' => ['title' => '저장된 안내', 'body' => '저장된 본문', 'background_color' => '#ffffff'],
        ]);
    }

    private function draft(array $override = []): array
    {
        return array_merge([
            'title' => '저장 전 제목',
            'variables' => [['key' => '혜택', 'value' => '첫 달 20% 할인']],
            'sections' => [[
                'id' => $this->section->id,
                'type' => 'text_notice',
                'content' => ['title' => '고치는 중인 안내 {혜택}', 'body' => '고치는 중', 'background_color' => '#ffffff'],
                'is_visible' => true,
            ]],
        ], $override);
    }

    public function test_저장하지_않은_내용으로_미리보기를_그린다(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/pages/{$this->page->id}/preview", $this->draft())
            ->assertOk()
            ->assertJsonPath('code', ResultCode::OK->value);

        $html = $response->json('data.html');
        $this->assertStringContainsString('고치는 중인 안내 첫 달 20% 할인', $html);
        $this->assertStringContainsString('<title>저장 전 제목</title>', $html);
        // 에디터가 고른 섹션으로 스크롤할 수 있게 섹션 id 를 붙여요.
        $this->assertStringContainsString('data-section-id="'.$this->section->id.'"', $html);

        // DB 는 그대로
        $this->assertSame('저장된 안내', $this->section->fresh()->content['title']);
        $this->assertSame('저장된 제목', $this->page->fresh()->title);
    }

    public function test_숨긴_섹션은_미리보기에_나오지_않는다(): void
    {
        Sanctum::actingAs($this->user);

        $draft = $this->draft();
        $draft['sections'][0]['is_visible'] = false;

        $html = $this->postJson("/api/pages/{$this->page->id}/preview", $draft)
            ->assertOk()
            ->json('data.html');

        $this->assertStringNotContainsString('고치는 중인 안내', $html);
    }

    public function test_없는_에셋_종류는_422(): void
    {
        Sanctum::actingAs($this->user);

        $draft = $this->draft();
        $draft['sections'][0]['type'] = 'no_such_type';

        $this->postJson("/api/pages/{$this->page->id}/preview", $draft)
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::VALIDATION_FAILED->value)
            ->assertJsonValidationErrors('sections.0.type');
    }

    public function test_다른_사람_페이지는_미리보기_할_수_없다(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/pages/{$this->page->id}/preview", $this->draft())
            ->assertForbidden()
            ->assertJsonPath('code', ResultCode::FORBIDDEN->value);
    }

    public function test_로그인하지_않으면_401(): void
    {
        $this->postJson("/api/pages/{$this->page->id}/preview", $this->draft())
            ->assertUnauthorized();
    }

    public function test_저장_전_테마도_미리보기에_반영된다(): void
    {
        Sanctum::actingAs($this->user);

        $html = $this->postJson("/api/pages/{$this->page->id}/preview", $this->draft([
            'theme' => ['primary_color' => '#ff6600', 'font' => 'gowun_dodum'],
        ]))->assertOk()->json('data.html');

        $this->assertStringContainsString('--pb-primary: #ff6600;', $html);
        $this->assertStringContainsString('family=Gowun+Dodum', $html);
    }
}
