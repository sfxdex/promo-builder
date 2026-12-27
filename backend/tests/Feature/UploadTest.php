<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_이미지를_올리면_주소를_돌려준다(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/uploads', [
            'file' => UploadedFile::fake()->image('banner.jpg', 1200, 600),
        ]);

        $response->assertCreated();

        $path = str_replace('/storage/', '', $response->json('data.url'));
        Storage::disk('public')->assertExists($path);
    }

    public function test_이미지가_아니면_올릴_수_없다(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/uploads', [
            'file' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_로그인하지_않으면_올릴_수_없다(): void
    {
        $this->postJson('/api/uploads', [])->assertUnauthorized();
    }

    public function test_올린_이미지는_보관함에_내_것만_최근_순서로_나온다(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Upload::factory()->for($user)->create(['original_name' => 'old.jpg', 'created_at' => now()->subDay()]);
        Upload::factory()->create(['original_name' => 'others.jpg']); // 다른 사람 이미지
        Sanctum::actingAs($user);

        $this->postJson('/api/uploads', ['file' => UploadedFile::fake()->image('new.jpg')])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'new.jpg');

        $this->getJson('/api/uploads')
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.original_name', 'new.jpg')
            ->assertJsonPath('data.items.1.original_name', 'old.jpg');
    }

    public function test_로그인하지_않으면_보관함을_볼_수_없다(): void
    {
        $this->getJson('/api/uploads')->assertUnauthorized();
    }

    public function test_화면에서_고르는_목록을_돌려준다(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/builder-options')
            ->assertOk()
            ->assertJsonPath('data.fonts.0.key', 'pretendard')
            ->assertJsonPath('data.templates.1.key', 'event')
            ->assertJsonPath('data.application_statuses.0.key', 'pending')
            ->assertJsonPath('data.apply_layouts.1.key', 'sticky')
            ->assertJsonPath('data.default_theme.font', 'pretendard')
            ->assertJsonPath('data.notices.application_retention', __('legal.applications.retention_notice', ['days' => config('builder.application_retention_days')]));
    }
}
