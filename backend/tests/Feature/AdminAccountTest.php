<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * 회원 구분: 일반 회원 / 최고관리자 (docs/policies/01-signup.md "회원 구분")
 */
class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_명령어로_최고관리자를_만든다(): void
    {
        $this->artisan('builder:create-admin')
            ->expectsQuestion(__('builder.commands.create_admin.ask_email'), 'Owner@Example.com')
            ->expectsQuestion(__('builder.commands.create_admin.ask_nickname'), '운영자')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password'), 'secret12!')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password_confirmation'), 'secret12!')
            ->expectsOutput(__('builder.commands.create_admin.created'))
            ->assertSuccessful();

        $admin = User::firstWhere('email', 'owner@example.com');
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('secret12!', $admin->password));
    }

    public function test_비밀번호_규칙에_맞지_않으면_만들지_않는다(): void
    {
        $this->artisan('builder:create-admin')
            ->expectsQuestion(__('builder.commands.create_admin.ask_email'), 'owner@example.com')
            ->expectsQuestion(__('builder.commands.create_admin.ask_nickname'), '운영자')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password'), 'password')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password_confirmation'), 'password')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_이미_있는_계정을_최고관리자로_바꿀_수_있다(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('builder:create-admin')
            ->expectsQuestion(__('builder.commands.create_admin.ask_email'), 'owner@example.com')
            ->expectsConfirmation(__('builder.commands.create_admin.confirm_promote'), 'yes')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_with_sample_옵션은_예시_페이지도_만든다(): void
    {
        $this->artisan('builder:create-admin', ['--with-sample' => true])
            ->expectsQuestion(__('builder.commands.create_admin.ask_email'), 'owner@example.com')
            ->expectsQuestion(__('builder.commands.create_admin.ask_nickname'), '운영자')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password'), 'secret12!')
            ->expectsQuestion(__('builder.commands.create_admin.ask_password_confirmation'), 'secret12!')
            ->assertSuccessful();

        $this->assertDatabaseHas('pages', ['slug' => 'sample-event']);
    }

    public function test_일반_회원은_남의_페이지를_못_보고_최고관리자는_볼_수_있다(): void
    {
        $page = Page::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/pages/{$page->id}")->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/pages/{$page->id}")->assertOk();
    }

    public function test_내_정보에_닉네임과_관리자_여부가_나온다(): void
    {
        Sanctum::actingAs(User::factory()->create(['nickname' => '홍길동']));

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.nickname', '홍길동')
            ->assertJsonPath('data.is_admin', false)
            ->assertJsonMissingPath('data.password');
    }
}
