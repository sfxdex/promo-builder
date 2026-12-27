<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Page;
use App\Models\PageVisit;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_로그인하지_않으면_대시보드를_볼_수_없다(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    public function test_내_페이지만_합쳐서_보여준다(): void
    {
        $user = User::factory()->create();
        $live = Page::factory()->for($user)->published()->create(['title' => '발행 페이지']);
        $draft = Page::factory()->for($user)->create();
        $others = Page::factory()->published()->create(); // 다른 사람 페이지

        PageVisit::factory()->count(3)->for($live)->create(['visitor_id' => 'a']);
        PageVisit::factory()->for($live)->create(['visitor_id' => 'b']);
        PageVisit::factory()->count(5)->for($others)->create();
        Application::factory()->for($live)->create();
        Application::factory()->count(2)->for($others)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/dashboard?days=7')
            ->assertOk()
            ->assertJsonPath('data.pages.total', 2)
            ->assertJsonPath('data.pages.published', 1)
            ->assertJsonPath('data.visits.value', 4)
            ->assertJsonPath('data.unique_visitors.value', 2)
            ->assertJsonPath('data.applications.value', 1)
            ->assertJsonPath('data.conversion_rate', 50)
            ->assertJsonCount(7, 'data.daily')
            ->assertJsonPath('data.top_pages.0.title', '발행 페이지')
            ->assertJsonPath('data.top_pages.0.visits', 4)
            // 페이지별 전환율도 상단과 같은 기준(신청 / 순방문자)
            ->assertJsonPath('data.top_pages.0.unique_visitors', 2)
            ->assertJsonPath('data.top_pages.0.conversion_rate', 50);
    }

    public function test_지난_기간과_비교한_증감률을_계산한다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();

        // 최근 7일 4번, 그 전 7일 2번 -> +100%
        PageVisit::factory()->count(4)->for($page)->create(['visited_on' => now()->toDateString()]);
        PageVisit::factory()->count(2)->for($page)->create(['visited_on' => now()->subDays(10)->toDateString()]);

        Sanctum::actingAs($user);

        $this->getJson('/api/dashboard?days=7')
            ->assertJsonPath('data.visits.value', 4)
            ->assertJsonPath('data.visits.previous', 2)
            ->assertJsonPath('data.visits.change_rate', 100);
    }

    public function test_최근_신청은_이름과_번호를_가린다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['name' => '홍길동', 'phone' => '01012345678']);

        Sanctum::actingAs($user);

        $this->getJson('/api/dashboard')
            ->assertJsonPath('data.recent_applications.0.name', '홍*동')
            ->assertJsonPath('data.recent_applications.0.phone', '010-****-5678')
            ->assertJsonMissing(['phone' => '01012345678']);
    }

    public function test_이름_가리기_규칙(): void
    {
        $this->assertSame('이', DashboardService::maskName('이'));
        $this->assertSame('김*', DashboardService::maskName('김철'));
        $this->assertSame('남**수', DashboardService::maskName('남궁민수'));
    }
}
