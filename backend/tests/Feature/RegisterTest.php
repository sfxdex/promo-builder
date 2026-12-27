<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Mail\RegistrationCodeMail;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Support\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 회원가입 (docs/policies/01-signup.md)
 */
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'secret12!';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** @param  array<string, mixed>  $overrides */
    private function register(array $overrides = []): TestResponse
    {
        return $this->postJson('/auth/register', array_merge([
            'email' => 'new@example.com',
            'nickname' => '새회원',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'agree_terms' => true,
            'agree_privacy' => true,
        ], $overrides));
    }

    /** 마지막으로 보낸 인증 코드 메일의 코드 */
    private function lastCode(): string
    {
        $code = '';
        Mail::assertSent(RegistrationCodeMail::class, function (RegistrationCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function verify(string $code, string $email = 'new@example.com'): TestResponse
    {
        return $this->postJson('/auth/register/verify', ['email' => $email, 'code' => $code]);
    }

    public function test_가입_요청은_코드를_메일로_보내고_회원은_아직_만들지_않는다(): void
    {
        $this->register()
            ->assertOk()
            ->assertJsonPath('code', ResultCode::REGISTRATION_CODE_SENT->value)
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.expires_in', 600)
            ->assertJsonPath('data.resend_after', 60);

        Mail::assertSent(RegistrationCodeMail::class, fn ($mail) => $mail->hasTo('new@example.com'));
        $this->assertDatabaseCount('users', 0);

        // 비밀번호와 코드는 해시로만 저장해요.
        $pending = PendingRegistration::firstOrFail();
        $this->assertNotSame(self::PASSWORD, $pending->password);
        $this->assertNotSame($this->lastCode(), $pending->code);
    }

    public function test_맞는_코드를_넣으면_회원이_생기고_바로_로그인된다(): void
    {
        $this->register();

        $this->verify($this->lastCode())
            ->assertCreated()
            ->assertJsonPath('code', ResultCode::REGISTRATION_COMPLETED->value)
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.nickname', '새회원')
            ->assertJsonPath('data.is_admin', false);

        $user = User::firstWhere('email', 'new@example.com');
        $this->assertNotNull($user);
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->registered_ip);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('pending_registrations', 0);

        // 가입할 때 정한 비밀번호로 로그인할 수 있어요. (해시를 다시 해시하지 않았는지)
        $this->postJson('/auth/logout');
        $this->postJson('/auth/login', ['email' => 'new@example.com', 'password' => self::PASSWORD])->assertOk();
    }

    public function test_다른_브라우저에서_코드를_넣으면_가입만_되고_로그인은_안_된다(): void
    {
        $this->register();
        $code = $this->lastCode();

        // 세션을 비워서 다른 브라우저인 것처럼 만들어요.
        $this->flushSession();

        $this->verify($code)
            ->assertCreated()
            ->assertJsonPath('code', ResultCode::REGISTRATION_COMPLETED_LOGIN_REQUIRED->value)
            ->assertJsonPath('data.logged_in', false);

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
        $this->assertGuest();
    }

    public function test_코드는_대소문자까지_정확히_맞아야_한다(): void
    {
        $this->register();
        $code = $this->lastCode();

        // 대소문자를 뒤집으면 틀린 코드예요. (숫자만 나온 드문 경우는 뒤집어도 같아서 건너뛰어요)
        $swapped = strtolower($code) === $code ? strtoupper($code) : strtolower($code);
        if ($swapped !== $code) {
            $this->verify($swapped)->assertJsonPath('code', ResultCode::VERIFICATION_CODE_INVALID->value);
        }

        // 붙여 넣을 때 딸려 온 앞뒤 공백은 괜찮아요.
        $this->verify("  {$code} ")->assertCreated();
    }

    public function test_틀린_코드는_남은_횟수를_알려주고_5번_틀리면_무효가_된다(): void
    {
        $this->register();
        $code = $this->lastCode();

        $this->verify('WRONG123')
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::VERIFICATION_CODE_INVALID->value)
            ->assertJsonPath('message', __('results.VERIFICATION_CODE_INVALID', ['remaining' => 4]))
            ->assertJsonValidationErrors('code');

        for ($i = 0; $i < 3; $i++) {
            $this->verify('WRONG123');
        }

        $this->verify('WRONG123')->assertJsonPath('code', ResultCode::VERIFICATION_CODE_LOCKED->value);

        // 무효가 된 뒤에는 맞는 코드도 안 돼요.
        $this->verify($code)->assertJsonPath('code', ResultCode::VERIFICATION_CODE_LOCKED->value);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_10분이_지난_코드는_만료된다(): void
    {
        $this->register();
        $code = $this->lastCode();

        $this->travel(11)->minutes();

        $this->verify($code)
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::VERIFICATION_CODE_EXPIRED->value);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_비밀번호는_영문_숫자_특수문자를_모두_넣어야_한다(): void
    {
        $response = $this->register(['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])->assertUnprocessable();

        // 빠진 규칙(숫자, 특수문자)을 모두 알려줘요. 순서는 상관없어요.
        $this->assertEqualsCanonicalizing(
            [__('validation.password.numbers'), __('validation.password.symbols')],
            $response->json('errors.password'),
        );

        $this->register(['password' => 'ab1!', 'password_confirmation' => 'ab1!'])
            ->assertJsonValidationErrors('password');

        $this->register(['password_confirmation' => 'different1!'])
            ->assertJsonPath('errors.password.0', __('validation.custom.password.confirmed'));

        Mail::assertNothingSent();
    }

    public function test_동의_항목은_서버에서_내려주고_가입할_때_모두_동의해야_한다(): void
    {
        $this->getJson('/auth/register/agreements')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'terms')
            ->assertJsonPath('data.1.key', 'privacy')
            ->assertJsonPath('data.1.label', __('legal.agreements.1.label'));

        $this->register(['agree_terms' => false, 'agree_privacy' => false, 'nickname' => 'a'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agree_terms', 'agree_privacy', 'nickname'])
            ->assertJsonPath('errors.agree_privacy.0', __('validation.custom.agree_privacy.accepted'));

        $this->register(['nickname' => str_repeat('가', 21)])->assertJsonValidationErrors('nickname');
    }

    public function test_닉네임은_중복을_허용한다(): void
    {
        User::factory()->create(['nickname' => '새회원']);

        $this->register()->assertOk();
    }

    public function test_이미_가입된_이메일은_대소문자가_달라도_막는다(): void
    {
        User::factory()->create(['email' => 'new@example.com']);

        $this->register(['email' => 'NEW@Example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', __('validation.custom.email.unique'));
    }

    public function test_가입_요청에_is_admin_을_넣어도_관리자가_되지_않는다(): void
    {
        $this->register(['is_admin' => true]);
        $this->verify($this->lastCode())->assertCreated()->assertJsonPath('data.is_admin', false);

        $this->assertFalse(User::firstWhere('email', 'new@example.com')->is_admin);
    }

    public function test_다시_받기는_60초에_한_번이고_새_코드만_통한다(): void
    {
        $this->register();
        $oldCode = $this->lastCode();

        $this->postJson('/auth/register/resend', ['email' => 'new@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('code', ResultCode::VERIFICATION_RESEND_TOO_SOON->value)
            ->assertHeader('Retry-After');

        $this->travel(61)->seconds();
        Mail::fake(); // 새로 보낸 메일만 보려고 비워요.

        $this->postJson('/auth/register/resend', ['email' => 'new@example.com'])
            ->assertOk()
            ->assertJsonPath('code', ResultCode::REGISTRATION_CODE_SENT->value);
        $newCode = $this->lastCode();

        if ($oldCode !== $newCode) {
            $this->verify($oldCode)->assertJsonPath('code', ResultCode::VERIFICATION_CODE_INVALID->value);
        }
        $this->verify($newCode)->assertCreated();
    }

    public function test_다시_받기는_1시간에_5번까지다(): void
    {
        $this->register(); // 1번째

        for ($i = 2; $i <= 5; $i++) {
            $this->travel(61)->seconds();
            $this->postJson('/auth/register/resend', ['email' => 'new@example.com'])->assertOk();
        }

        $this->travel(61)->seconds();
        $this->postJson('/auth/register/resend', ['email' => 'new@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('code', ResultCode::VERIFICATION_SEND_LIMIT->value);

        // 1시간이 지나면 다시 받을 수 있어요.
        $this->travel(1)->hours();
        $this->postJson('/auth/register/resend', ['email' => 'new@example.com'])->assertOk();
    }

    public function test_가입_대기가_없으면_만료로_안내한다(): void
    {
        $this->postJson('/auth/register/resend', ['email' => 'nobody@example.com'])
            ->assertJsonPath('code', ResultCode::VERIFICATION_CODE_EXPIRED->value);

        $this->verify('ABCD2345', 'nobody@example.com')
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::VERIFICATION_CODE_EXPIRED->value);
    }

    public function test_같은_ip_에서_가입_요청은_1시간에_10번까지다(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->register(['email' => "user{$i}@example.com"])->assertOk();
        }

        $this->register(['email' => 'user11@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('code', ResultCode::REGISTRATION_THROTTLED->value);
    }

    public function test_인증_코드는_영문_대소문자와_숫자_8자리다(): void
    {
        $codes = [];
        for ($i = 0; $i < 50; $i++) {
            $code = VerificationCode::generate();
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', $code);
            $codes[] = $code;
        }

        // 50개 중 소문자가 한 번도 안 나오면 대소문자를 섞지 않는 거예요.
        $this->assertMatchesRegularExpression('/[a-z]/', implode('', $codes));
    }

    public function test_하루_지난_가입_대기는_정리된다(): void
    {
        $this->register();
        $this->travel(2)->days();

        $this->artisan('model:prune', ['--model' => [PendingRegistration::class]]);

        $this->assertDatabaseCount('pending_registrations', 0);
    }
}
