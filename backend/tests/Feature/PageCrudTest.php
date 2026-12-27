<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\Application;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PageCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_로그인하지_않으면_목록을_볼_수_없다(): void
    {
        $this->app['auth']->forgetGuards(); // Sanctum::actingAs 풀기

        $this->getJson('/api/pages')->assertUnauthorized();
    }

    public function test_내_페이지만_목록에_나온다(): void
    {
        Page::factory()->count(2)->for($this->user)->create();
        Page::factory()->create(); // 다른 사람 페이지

        $this->getJson('/api/pages')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_페이지를_만들면_초안으로_저장된다(): void
    {
        $response = $this->postJson('/api/pages', [
            'title' => '봄맞이 이벤트',
            'slug' => 'spring-event',
            'starts_at' => '2027-03-01 00:00:00',
            'ends_at' => '2027-03-31 23:59:59',
            'variables' => [['key' => '기간', 'value' => '3월 한 달']],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'spring-event')
            ->assertJsonPath('data.status', Page::STATUS_DRAFT);

        $this->assertDatabaseHas('pages', [
            'user_id' => $this->user->id,
            'slug' => 'spring-event',
        ]);
    }

    public function test_필수값이_없거나_주소가_잘못되면_만들_수_없다(): void
    {
        Page::factory()->create(['slug' => 'taken']);

        $this->postJson('/api/pages', ['slug' => 'taken'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'slug']);

        $this->postJson('/api/pages', ['title' => '제목', 'slug' => '한글 주소'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_종료일이_시작일보다_빠르면_만들_수_없다(): void
    {
        $this->postJson('/api/pages', [
            'title' => '이벤트',
            'slug' => 'event',
            'starts_at' => '2027-03-10',
            'ends_at' => '2027-03-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at');
    }

    public function test_상세를_보면_섹션이_순서대로_나온다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        Section::factory()->for($page)->create(['sort_order' => 2, 'content' => ['title' => '두번째', 'body' => 'b']]);
        Section::factory()->for($page)->create(['sort_order' => 1, 'content' => ['title' => '첫번째', 'body' => 'a']]);

        $this->getJson("/api/pages/{$page->id}")
            ->assertOk()
            ->assertJsonPath('data.sections.0.content.title', '첫번째')
            ->assertJsonPath('data.sections.1.content.title', '두번째');
    }

    public function test_다른_사람_페이지는_보거나_고칠_수_없다(): void
    {
        $otherPage = Page::factory()->create();

        $this->getJson("/api/pages/{$otherPage->id}")->assertForbidden();
        $this->putJson("/api/pages/{$otherPage->id}", ['title' => '해킹'])->assertForbidden();
        $this->deleteJson("/api/pages/{$otherPage->id}")->assertForbidden();
    }

    public function test_페이지를_수정한다(): void
    {
        $page = Page::factory()->for($this->user)->create(['slug' => 'old-slug']);

        $this->putJson("/api/pages/{$page->id}", [
            'title' => '바뀐 제목',
            'slug' => 'new-slug',
        ])->assertOk()->assertJsonPath('data.title', '바뀐 제목');

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'slug' => 'new-slug']);
    }

    public function test_같은_주소로_다시_저장해도_중복_오류가_나지_않는다(): void
    {
        $page = Page::factory()->for($this->user)->create(['slug' => 'same']);

        $this->putJson("/api/pages/{$page->id}", ['slug' => 'same'])->assertOk();
    }

    public function test_페이지를_지우면_섹션도_같이_지워진다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        $section = Section::factory()->for($page)->create();

        $this->deleteJson("/api/pages/{$page->id}")
            ->assertOk()
            ->assertJsonPath('code', ResultCode::PAGE_DELETED->value);

        $this->assertModelMissing($page);
        $this->assertModelMissing($section);
    }

    public function test_페이지를_복사하면_섹션까지_초안으로_복사된다(): void
    {
        $page = Page::factory()->for($this->user)->published()->create(['slug' => 'event']);
        Section::factory()->count(3)->for($page)->create();

        $response = $this->postJson("/api/pages/{$page->id}/duplicate");

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'event-copy')
            ->assertJsonPath('data.status', Page::STATUS_DRAFT)
            ->assertJsonCount(3, 'data.sections');

        // 한 번 더 복사하면 주소가 겹치지 않게 숫자가 붙어요.
        $this->postJson("/api/pages/{$page->id}/duplicate")
            ->assertJsonPath('data.slug', 'event-copy-2');
    }

    public function test_보이는_섹션이_없으면_발행할_수_없다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        Section::factory()->for($page)->create(['is_visible' => false]);

        $this->postJson("/api/pages/{$page->id}/publish")
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::PUBLISH_NO_VISIBLE_SECTION->value)
            ->assertJsonPath('message', ResultCode::PUBLISH_NO_VISIBLE_SECTION->message());
    }

    public function test_발행하면_보이는_섹션만_스냅샷으로_저장된다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        Section::factory()->for($page)->create(['sort_order' => 1]);
        Section::factory()->for($page)->create(['sort_order' => 2, 'is_visible' => false]);

        $this->postJson("/api/pages/{$page->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', Page::STATUS_PUBLISHED);

        $page->refresh();
        $this->assertNotNull($page->published_at);
        $this->assertCount(1, $page->published_snapshot['sections']);
    }

    public function test_발행을_취소하면_초안으로_돌아간다(): void
    {
        $page = Page::factory()->for($this->user)->published()->create();

        $this->postJson("/api/pages/{$page->id}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', Page::STATUS_DRAFT);

        $this->assertNull($page->fresh()->published_snapshot);
    }

    public function test_공유_설명과_썸네일을_저장하고_발행_스냅샷에_넣는다(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $page = Page::factory()->for($user)->create();
        Section::factory()->for($page)->create();

        $this->putJson("/api/pages/{$page->id}", [
            'og_description' => '카카오톡에 보일 설명',
            'og_image' => '/storage/uploads/share.jpg',
        ])->assertOk()
            ->assertJsonPath('data.og_description', '카카오톡에 보일 설명');

        $this->postJson("/api/pages/{$page->id}/publish")->assertOk();

        $this->assertSame('/storage/uploads/share.jpg', $page->fresh()->published_snapshot['og_image']);
    }

    public function test_공유_썸네일에_위험한_주소는_저장할_수_없다(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $page = Page::factory()->for($user)->create();

        $this->putJson("/api/pages/{$page->id}", ['og_image' => 'javascript:alert(1)'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('og_image');
    }

    public function test_시작_구성을_고르면_섹션이_들어간_채로_만들어진다(): void
    {
        $response = $this->postJson('/api/pages', ['title' => '이벤트', 'slug' => 'new-event', 'template' => 'event'])
            ->assertCreated();

        $types = array_column($response->json('data.sections'), 'type');
        $this->assertSame(config('builder.templates.event.sections'), $types);
    }

    public function test_없는_시작_구성은_고를_수_없다(): void
    {
        $this->postJson('/api/pages', ['title' => '이벤트', 'slug' => 'new-event', 'template' => 'no-such'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('template');
    }

    public function test_테마를_저장하고_발행_스냅샷에_넣는다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        Section::factory()->for($page)->create();

        $this->putJson("/api/pages/{$page->id}", ['theme' => ['primary_color' => '#8B5E34', 'font' => 'noto_serif', 'apply_layout' => 'sticky']])
            ->assertOk()
            ->assertJsonPath('data.theme.primary_color', '#8b5e34')
            ->assertJsonPath('data.theme.font', 'noto_serif')
            ->assertJsonPath('data.theme.apply_layout', 'sticky');

        $this->postJson("/api/pages/{$page->id}/publish")->assertOk();

        $this->assertSame('noto_serif', $page->fresh()->published_snapshot['theme']['font']);
        $this->assertSame('sticky', $page->fresh()->published_snapshot['theme']['apply_layout']);
    }

    public function test_테마_색과_글꼴은_정해진_형식만_저장된다(): void
    {
        $page = Page::factory()->for($this->user)->create();

        $this->putJson("/api/pages/{$page->id}", ['theme' => ['primary_color' => 'red', 'font' => 'comic_sans', 'apply_layout' => 'floating']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme.primary_color', 'theme.font', 'theme.apply_layout']);
    }

    public function test_목록에_신청_수가_나온다(): void
    {
        $page = Page::factory()->for($this->user)->create();
        Application::factory()->count(2)->for($page)->create();

        $this->getJson('/api/pages')->assertOk()->assertJsonPath('data.0.applications_count', 2);
    }

    public function test_같은_이름의_변수는_저장할_수_없다(): void
    {
        $page = Page::factory()->for($this->user)->create();

        $this->putJson("/api/pages/{$page->id}", [
            'variables' => [['key' => '기간', 'value' => '1월'], ['key' => '기간', 'value' => '2월']],
        ])->assertUnprocessable()->assertJsonValidationErrors('variables.1.key');
    }

    public function test_발행된_페이지는_보이는_섹션이_없으면_이전_발행본이_유지된다고_알려준다(): void
    {
        $page = Page::factory()->for($this->user)->published()->create();
        Section::factory()->for($page)->create(['is_visible' => false]);

        $this->postJson("/api/pages/{$page->id}/publish")
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE->value);
    }

    public function test_주소는_소문자로_저장한다(): void
    {
        $this->postJson('/api/pages', ['title' => '이벤트', 'slug' => 'QA-Upper_Case'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'qa-upper_case');
    }

    public function test_종료일만_바꿔도_저장된_시작일보다_뒤여야_한다(): void
    {
        $page = Page::factory()->for($this->user)->create(['starts_at' => '2027-01-05 00:00:00', 'ends_at' => null]);

        $this->putJson("/api/pages/{$page->id}", ['ends_at' => '2027-01-01 00:00:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ends_at');

        $this->putJson("/api/pages/{$page->id}", ['ends_at' => '2027-01-10 00:00:00'])->assertOk();
    }
}
