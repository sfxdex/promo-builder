<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_올바른_정보로_로그인하면_사용자_정보를_돌려준다(): void
    {
        $user = User::factory()->create(['password' => 'secret1234']);

        $response = $this->postJson('/auth/login', [
            'email' => $user->email,
            'password' => 'secret1234',
        ]);

        $response->assertOk()->assertJsonPath('code', ResultCode::LOGGED_IN->value)->assertJsonPath('data.email', $user->email);
        $this->assertAuthenticatedAs($user);
    }

    public function test_비밀번호가_틀리면_422_를_돌려준다(): void
    {
        $user = User::factory()->create(['password' => 'secret1234']);

        $this->postJson('/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::LOGIN_FAILED->value)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_로그인을_5번_틀리면_잠시_막는다(): void
    {
        $user = User::factory()->create(['password' => 'secret1234']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/auth/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        // 6번째는 비밀번호가 맞아도 막혀요.
        $this->postJson('/auth/login', [
            'email' => $user->email,
            'password' => 'secret1234',
        ])->assertTooManyRequests()
            ->assertJsonPath('code', ResultCode::LOGIN_THROTTLED->value)
            ->assertHeader('Retry-After');
    }

    public function test_로그아웃하면_로그인이_풀린다(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/auth/logout')
            ->assertOk()
            ->assertJsonPath('code', ResultCode::LOGGED_OUT->value);

        $this->assertGuest('web');
    }

    public function test_로그인하지_않으면_내_정보를_볼_수_없다(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_로그인하면_내_정보를_볼_수_있다(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password');
    }
}
