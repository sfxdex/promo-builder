<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'slug' => 'event-'.Str::lower(Str::random(8)),
            'status' => Page::STATUS_DRAFT,
            'variables' => [],
        ];
    }

    /** 발행된 페이지. 스냅샷은 섹션 없이 기본값만 넣어요. */
    public function published(array $sections = []): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Page::STATUS_PUBLISHED,
            'published_at' => now(),
            'published_snapshot' => [
                'title' => $attributes['title'],
                'variables' => [],
                'sections' => $sections,
            ],
        ]);
    }
}
