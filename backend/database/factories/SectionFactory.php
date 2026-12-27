<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Page;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'type' => 'text_notice',
            'content' => [
                'title' => '안내',
                'body' => fake()->sentence(),
                'background_color' => '#ffffff',
            ],
            'sort_order' => 1,
            'is_visible' => true,
        ];
    }
}
