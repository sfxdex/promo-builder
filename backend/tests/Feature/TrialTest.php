<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Http\Controllers\TrialController;
use App\Models\Application;
use App\Models\Page;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** 체험판 모드 (docs/policies/05-trial-mode.md) */
class TrialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['builder.trial.enabled' => true]);
    }

    public function test_체험판_정보를_알려준다(): void
    {
        $this->getJson('/auth/trial')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.minutes', 60)
            ->assertJsonPath('data.notice', __('builder.trial.admin_notice', ['minutes' => 60]));
    }

    public function test_체험판을_시작하면_1시간짜리_계정으로_로그인된다(): void
    {
        $this->postJson('/auth/trial/start')
            ->assertOk()
            ->assertJsonPath('code', ResultCode::TRIAL_STARTED->value)
            ->assertJsonPath('data.is_trial', true);

        $user = User::sole();
        $this->assertTrue($user->isTrial());
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($user->trial_expires_at), 1);
        $this->assertAuthenticatedAs($user);
    }

    public function test_같은_브라우저에서_다시_누르면_새로_만들지_않는다(): void
    {
        $this->postJson('/auth/trial/start')->assertOk();
        $this->postJson('/auth/trial/start')->assertOk();

        $this->assertSame(1, User::count());
    }

    public function test_로그아웃해도_같은_브라우저에서는_같은_체험판으로_이어서_들어간다(): void
    {
        $this->travelTo(now()->startOfMinute());
        // 브라우저처럼 받은 쿠키(암호화된 값)를 그대로 다시 보내요. JSON 요청은 withCredentials() 가 있어야 쿠키를 보내요.
        $cookie = $this->postJson('/auth/trial/start')->assertOk()->getCookie(TrialController::COOKIE, decrypt: false);
        $expiresAt = User::sole()->trial_expires_at;

        // 로그아웃: 로그인 세션은 사라지고 체험판 쿠키만 남은 상태
        $this->travel(10)->minutes();
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->withCredentials()->withUnencryptedCookie(TrialController::COOKIE, $cookie->getValue())
            ->getJson('/auth/trial')
            ->assertJsonPath('data.resumable', true);

        $this->withCredentials()->withUnencryptedCookie(TrialController::COOKIE, $cookie->getValue())
            ->postJson('/auth/trial/start')
            ->assertOk();

        $this->assertSame(1, User::count());
        $this->assertTrue(User::sole()->trial_expires_at->equalTo($expiresAt)); // 시간이 처음으로 돌아가지 않아요
        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_다른_사람의_체험판_쿠키는_만료된_계정이면_쓰지_않는다(): void
    {
        $expired = User::factory()->trial(-1)->create(['registered_ip' => '10.0.0.1']);

        $this->withCredentials()->withCookie(TrialController::COOKIE, (string) $expired->id)
            ->postJson('/auth/trial/start')
            ->assertOk();

        $this->assertSame(2, User::count());
        $this->assertNotSame($expired->id, auth()->id());
    }

    public function test_체험판_모드가_꺼져_있으면_시작할_수_없다(): void
    {
        config(['builder.trial.enabled' => false]);

        $this->postJson('/auth/trial/start')->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_같은_ip_에서는_1시간에_3개까지만_만든다(): void
    {
        User::factory()->trial()->count(3)->create(['registered_ip' => '127.0.0.1']);

        $this->postJson('/auth/trial/start')
            ->assertTooManyRequests()
            ->assertJsonPath('code', ResultCode::TRIAL_IP_LIMIT->value);
    }

    public function test_동시_체험판이_가득_차면_만들_수_없다(): void
    {
        config(['builder.trial.max_active' => 2]);
        User::factory()->trial()->count(2)->create(['registered_ip' => '10.0.0.9']);

        $this->postJson('/auth/trial/start')
            ->assertServiceUnavailable()
            ->assertJsonPath('code', ResultCode::TRIAL_FULL->value);
    }

    public function test_체험판_모드에서는_회원가입과_비밀번호_찾기를_막는다(): void
    {
        $this->getJson('/auth/register/agreements')->assertNotFound();
        $this->postJson('/auth/register', [])->assertNotFound();
        $this->postJson('/auth/password/forgot', ['email' => 'a@example.com'])->assertNotFound();
    }

    public function test_시간이_지난_체험판은_관리자_api_를_쓸_수_없다(): void
    {
        Sanctum::actingAs(User::factory()->trial(-1)->create());

        $this->getJson('/api/pages')
            ->assertUnauthorized()
            ->assertJsonPath('code', ResultCode::TRIAL_EXPIRED->value);
    }

    public function test_체험판은_페이지를_3개까지만_만든다(): void
    {
        $user = User::factory()->trial()->create();
        Page::factory()->count(3)->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/pages', ['title' => '네 번째', 'slug' => 'fourth'])
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::TRIAL_PAGE_LIMIT->value);
    }

    public function test_체험판_이미지는_계정별_폴더에_저장하고_20장까지만_받는다(): void
    {
        Storage::fake('public');
        $user = User::factory()->trial()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/uploads', ['file' => UploadedFile::fake()->image('a.jpg')])->assertCreated();
        $this->assertStringStartsWith("trial/{$user->id}/", Upload::sole()->path);

        Upload::factory()->count(19)->for($user)->create();
        $this->postJson('/api/uploads', ['file' => UploadedFile::fake()->image('b.jpg')])
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::TRIAL_UPLOAD_LIMIT->value);
    }

    public function test_체험판은_비밀번호를_바꿀_수_없다(): void
    {
        Sanctum::actingAs(User::factory()->trial()->create());

        $this->putJson('/api/me/password', [
            'current_password' => 'x',
            'password' => 'newpass12!',
            'password_confirmation' => 'newpass12!',
        ])->assertForbidden();
    }

    public function test_체험판_공개_페이지에는_안내_띠와_noindex_를_붙인다(): void
    {
        Page::factory()->for(User::factory()->trial())->published([
            ['type' => 'text_notice', 'content' => ['body' => '안내']],
        ])->create(['slug' => 'trial-page']);

        $this->get('/p/trial-page')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee(__('legal.trial.page_notice'));
    }

    public function test_일반_회원_페이지에는_안내_띠를_붙이지_않는다(): void
    {
        Page::factory()->published([
            ['type' => 'text_notice', 'content' => ['body' => '안내']],
        ])->create(['slug' => 'normal-page']);

        $this->get('/p/normal-page')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertDontSee(__('legal.trial.page_notice'));
    }

    public function test_시간이_지난_체험판_페이지는_삭제_전이라도_공개하지_않는다(): void
    {
        Page::factory()->for(User::factory()->trial(-1))->published([
            ['type' => 'text_notice', 'content' => ['body' => '안내']],
        ])->create(['slug' => 'old-trial']);

        $this->get('/p/old-trial')->assertNotFound();
        $this->postJson('/api/public/visits', ['slug' => 'old-trial', 'visitor_id' => 'v1'])->assertNotFound();
        $this->postJson('/api/public/applications', ['slug' => 'old-trial', 'name' => '홍길동', 'phone' => '010-1234-5678', 'agree' => true])
            ->assertNotFound();
    }

    public function test_지우는_명령은_시간이_지난_체험판과_그_데이터와_파일만_지운다(): void
    {
        Storage::fake('public');

        $expired = User::factory()->trial(-1)->create();
        $page = Page::factory()->for($expired)->create();
        Application::factory()->for($page)->create();
        Storage::disk('public')->put("trial/{$expired->id}/a.jpg", 'x');

        $active = User::factory()->trial(30)->create();
        $member = User::factory()->create();
        Page::factory()->for($member)->create();

        $this->artisan('builder:prune-trials')->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelMissing($page);
        $this->assertSame(0, Application::count());
        Storage::disk('public')->assertMissing("trial/{$expired->id}/a.jpg");

        $this->assertModelExists($active);
        $this->assertModelExists($member);
        $this->assertSame(1, $member->pages()->count());
    }
}
