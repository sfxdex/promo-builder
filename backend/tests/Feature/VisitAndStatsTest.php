<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\Application;
use App\Models\Page;
use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VisitAndStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_방문을_기록한다(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'event']);

        $this->postJson('/api/public/visits', [
            'slug' => 'event',
            'visitor_id' => 'visitor-1',
            'utm_source' => 'instagram',
            'utm_campaign' => 'newyear',
        ])->assertOk()->assertJsonPath('code', ResultCode::VISIT_RECORDED->value);

        $this->assertDatabaseHas('page_visits', [
            'page_id' => $page->id,
            'visitor_id' => 'visitor-1',
            'utm_source' => 'instagram',
            'visited_on' => now()->toDateString(),
        ]);
    }

    public function test_봇_방문은_세지_않는다(): void
    {
        Page::factory()->published()->create(['slug' => 'event']);

        $this->withHeader('User-Agent', 'Googlebot/2.1')
            ->postJson('/api/public/visits', ['slug' => 'event', 'visitor_id' => 'bot'])
            ->assertOk()
            ->assertJsonPath('code', ResultCode::VISIT_SKIPPED->value);

        $this->assertSame(0, PageVisit::count());
    }

    public function test_초안_페이지_방문은_기록하지_않는다(): void
    {
        Page::factory()->create(['slug' => 'event']);

        $this->postJson('/api/public/visits', ['slug' => 'event', 'visitor_id' => 'v'])
            ->assertNotFound();
    }

    public function test_유입_경로별_통계를_계산한다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();

        // 인스타: 2명이 3번 방문, 1명 신청
        PageVisit::factory()->for($page)->create(['visitor_id' => 'a', 'utm_source' => 'instagram']);
        PageVisit::factory()->for($page)->create(['visitor_id' => 'a', 'utm_source' => 'instagram']);
        PageVisit::factory()->for($page)->create(['visitor_id' => 'b', 'utm_source' => 'instagram']);
        Application::factory()->for($page)->create(['utm_source' => 'instagram']);

        // 직접 유입: 1명 방문, 신청 없음
        PageVisit::factory()->for($page)->create(['visitor_id' => 'c', 'utm_source' => null]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/pages/{$page->id}/stats?days=7")->assertOk();

        $response->assertJsonPath('data.total.visits', 4)
            ->assertJsonPath('data.total.unique_visitors', 3)
            ->assertJsonPath('data.total.applications', 1)
            ->assertJsonPath('data.total.conversion_rate', 33.3)
            ->assertJsonCount(7, 'data.daily');

        $instagram = collect($response->json('data.by_source'))->firstWhere('source', 'instagram');
        $this->assertSame(3, $instagram['visits']);
        $this->assertSame(2, $instagram['unique_visitors']);
        $this->assertSame(1, $instagram['applications']);
        $this->assertEquals(50.0, $instagram['conversion_rate']);

        $direct = collect($response->json('data.by_source'))->firstWhere('source', null); // utm 없음 = 직접 유입
        $this->assertSame(1, $direct['visits']);

        $today = collect($response->json('data.daily'))->last();
        $this->assertSame(4, $today['visits']);
        $this->assertSame(1, $today['applications']);
    }

    public function test_다른_사람_페이지_통계는_볼_수_없다(): void
    {
        $page = Page::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/pages/{$page->id}/stats")->assertForbidden();
    }

    public function test_방문_기록_없는_신청도_유입_경로별_합계에_들어간다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        PageVisit::factory()->for($page)->create(['visitor_id' => 'a', 'utm_source' => 'instagram']);
        Application::factory()->for($page)->create(['utm_source' => 'instagram']);
        Application::factory()->for($page)->create(['utm_source' => 'naver']);
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/pages/{$page->id}/stats?days=7")->assertOk();

        $bySource = collect($response->json('data.by_source'));
        $this->assertSame($response->json('data.total.applications'), $bySource->sum('applications'));
        $naver = $bySource->firstWhere('source', 'naver');
        $this->assertSame(0, $naver['visits']);
        $this->assertSame(1, $naver['applications']);
    }
}
