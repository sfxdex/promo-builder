<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

/** 우리가 던진 에러든 Laravel 이 던진 에러든 body 모양 { code, message, data, errors } 이 같은지 확인해요. */
class ApiResponseFormatTest extends TestCase
{
    use RefreshDatabase;

    private const SHAPE = ['code', 'message', 'data', 'errors'];

    public function test_모든_결과_코드에_문구가_있다(): void
    {
        foreach (ResultCode::cases() as $code) {
            $this->assertTrue(Lang::has('results.'.$code->value), "lang/ko/results.php 에 {$code->value} 문구가 없어요.");
        }
    }

    public function test_문구_파일에_쓰지_않는_코드가_남아있지_않다(): void
    {
        $codes = array_map(fn (ResultCode $code) => $code->value, ResultCode::cases());

        $this->assertEqualsCanonicalizing($codes, array_keys(__('results')));
    }

    public function test_성공_코드는_2xx_실패_코드는_4xx_5xx(): void
    {
        $this->assertTrue(ResultCode::PAGE_CREATED->isSuccess());
        $this->assertFalse(ResultCode::NOT_FOUND->isSuccess());
        $this->assertSame(ResultCode::NOT_FOUND, ResultCode::fromHttpStatus(ResultCode::NOT_FOUND->status()));
        $this->assertSame(ResultCode::SESSION_EXPIRED, ResultCode::fromHttpStatus(ResultCode::SESSION_EXPIRED->status()));
        $this->assertSame(ResultCode::SERVER_ERROR, ResultCode::fromHttpStatus(ResultCode::SERVER_ERROR->status() + 2));
    }

    public function test_성공_응답_모양(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonStructure(self::SHAPE)
            ->assertJsonPath('code', ResultCode::OK->value)
            ->assertJsonPath('message', ResultCode::OK->message())
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password')
            ->assertJsonPath('errors', null);
    }

    public function test_로그인이_필요하면_401_과_unauthenticated(): void
    {
        $this->assertError($this->getJson('/api/pages'), ResultCode::UNAUTHENTICATED);
    }

    public function test_다른_사람_페이지는_403_과_forbidden(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $page = Page::factory()->create();

        $this->assertError($this->getJson("/api/pages/{$page->id}"), ResultCode::FORBIDDEN);
    }

    public function test_없는_데이터와_없는_주소는_404_와_not_found(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->assertError($this->getJson('/api/pages/999999'), ResultCode::NOT_FOUND);
        $this->assertError($this->getJson('/api/no-such-api'), ResultCode::NOT_FOUND);
    }

    public function test_지원하지_않는_방식은_405_와_method_not_allowed(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->assertError($this->deleteJson('/api/dashboard'), ResultCode::METHOD_NOT_ALLOWED);
    }

    public function test_입력값_오류는_422_와_칸별_errors(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/pages', []);

        $this->assertError($response, ResultCode::VALIDATION_FAILED);
        $response->assertJsonValidationErrors(['title', 'slug']);
    }

    public function test_요청_제한에_걸리면_429_와_too_many_requests(): void
    {
        // 공개 신청 API 는 1분에 10번까지
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/public/applications', []);
        }

        $response = $this->postJson('/api/public/applications', []);

        $this->assertError($response, ResultCode::TOO_MANY_REQUESTS);
        $response->assertHeader('Retry-After');
    }

    public function test_예상하지_못한_에러는_500_과_server_error(): void
    {
        Route::get('/api/test-only/explode', fn () => throw new RuntimeException('test'));

        $this->assertError($this->getJson('/api/test-only/explode'), ResultCode::SERVER_ERROR);
    }

    public function test_공개_페이지는_json_이_아니라_html_404(): void
    {
        $response = $this->get('/p/no-such-page')->assertNotFound();

        $this->assertStringNotContainsString('application/json', (string) $response->headers->get('Content-Type'));
    }

    private function assertError($response, ResultCode $code): void
    {
        $response->assertStatus($code->status())
            ->assertJsonStructure(self::SHAPE)
            ->assertJsonPath('code', $code->value)
            ->assertJsonPath('message', $code->message())
            ->assertJsonPath('data', null);
    }
}
