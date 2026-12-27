<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Mail\PasswordChangedMail;
use App\Mail\PasswordResetCodeMail;
use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** 비밀번호 찾기와 비밀번호 변경 (docs/policies/03-password.md) */
class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'newpass12!';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create(['email' => 'me@example.com', 'password' => 'oldpass12!']);
    }

    private function forgot(string $email = 'me@example.com'): TestResponse
    {
        return $this->postJson('/auth/password/forgot', ['email' => $email]);
    }

    private function lastCode(): string
    {
        $code = '';
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function reset(string $code, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->postJson('/auth/password/reset', [
            'email' => 'me@example.com',
            'code' => $code,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_가입된_이메일이면_코드를_보내고_없는_이메일도_같은_응답을_준다(): void
    {
        $this->forgot()->assertOk()->assertJsonPath('code', ResultCode::PASSWORD_RESET_CODE_SENT->value);
        Mail::assertSent(PasswordResetCodeMail::class, fn ($mail) => $mail->hasTo('me@example.com'));

        Mail::fake();
        $this->forgot('nobody@example.com')
            ->assertOk()
            ->assertJsonPath('code', ResultCode::PASSWORD_RESET_CODE_SENT->value)
            ->assertJsonPath('message', __('results.PASSWORD_RESET_CODE_SENT'));
        Mail::assertNothingSent();
    }

    public function test_맞는_코드와_새_비밀번호로_바꾸면_새_비밀번호로만_로그인된다(): void
    {
        $this->forgot();

        $this->reset($this->lastCode())->assertOk()->assertJsonPath('code', ResultCode::PASSWORD_RESET_COMPLETED->value);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->user->fresh()->password));
        $this->assertDatabaseCount('password_reset_codes', 0);
        Mail::assertSent(PasswordChangedMail::class, fn ($mail) => $mail->hasTo('me@example.com'));
        $this->assertGuest(); // 바로 로그인시키지 않아요

        $this->postJson('/auth/login', ['email' => 'me@example.com', 'password' => 'oldpass12!'])->assertUnprocessable();
        $this->postJson('/auth/login', ['email' => 'me@example.com', 'password' => self::NEW_PASSWORD])->assertOk();
    }

    public function test_코드는_대소문자까지_맞아야_하고_5번_틀리면_무효가_된다(): void
    {
        $this->forgot();
        $code = $this->lastCode();

        $this->reset('WRONG123')
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::VERIFICATION_CODE_INVALID->value);

        for ($i = 0; $i < 4; $i++) {
            $this->reset('WRONG123');
        }

        $this->reset($code)->assertJsonPath('code', ResultCode::VERIFICATION_CODE_LOCKED->value);
        $this->assertTrue(Hash::check('oldpass12!', $this->user->fresh()->password));
    }

    public function test_10분이_지난_코드는_만료된다(): void
    {
        $this->forgot();
        $code = $this->lastCode();
        $this->travel(11)->minutes();

        $this->reset($code)->assertJsonPath('code', ResultCode::VERIFICATION_CODE_EXPIRED->value);
    }

    public function test_새_비밀번호도_가입과_같은_규칙을_지켜야_한다(): void
    {
        $this->forgot();

        $this->reset($this->lastCode(), 'abcdefgh')->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_다시_받기_제한에_걸려도_같은_응답을_주고_메일만_보내지_않는다(): void
    {
        $this->forgot();
        Mail::fake();

        $this->forgot()->assertOk()->assertJsonPath('code', ResultCode::PASSWORD_RESET_CODE_SENT->value);
        Mail::assertNothingSent();

        $this->travel(61)->seconds();
        $this->forgot()->assertOk();
        Mail::assertSent(PasswordResetCodeMail::class);
    }

    public function test_코드_요청이_없으면_만료로_안내한다(): void
    {
        $this->reset('ABCD2345')->assertUnprocessable()->assertJsonPath('code', ResultCode::VERIFICATION_CODE_EXPIRED->value);
    }

    public function test_같은_ip_에서_찾기_요청은_1시간에_10번까지다(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->forgot("user{$i}@example.com")->assertOk();
        }

        $this->forgot('user11@example.com')->assertTooManyRequests()->assertJsonPath('code', ResultCode::TOO_MANY_REQUESTS->value);
    }

    public function test_하루_지난_코드_기록은_정리된다(): void
    {
        $this->forgot();
        $this->travel(2)->days();

        $this->artisan('model:prune', ['--model' => [PasswordResetCode::class]]);

        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    // ---------- 로그인 후 비밀번호 변경 ----------

    public function test_로그인한_상태에서_현재_비밀번호를_확인하고_바꾼다(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/me/password', [
            'current_password' => 'oldpass12!',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk()->assertJsonPath('code', ResultCode::PASSWORD_CHANGED->value);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->user->fresh()->password));
        Mail::assertSent(PasswordChangedMail::class);
    }

    public function test_현재_비밀번호가_틀리면_바꾸지_않는다(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/me/password', [
            'current_password' => 'wrong12!',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::CURRENT_PASSWORD_MISMATCH->value)
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('oldpass12!', $this->user->fresh()->password));
        Mail::assertNothingSent();
    }

    public function test_새_비밀번호는_현재_비밀번호와_달라야_한다(): void
    {
        Sanctum::actingAs($this->user);

        $this->putJson('/api/me/password', [
            'current_password' => 'oldpass12!',
            'password' => 'oldpass12!',
            'password_confirmation' => 'oldpass12!',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.password.0', __('validation.custom.password.different'));
    }

    public function test_로그인하지_않으면_비밀번호를_바꿀_수_없다(): void
    {
        $this->putJson('/api/me/password', ['current_password' => 'a', 'password' => 'b', 'password_confirmation' => 'b'])->assertUnauthorized();
    }
}
