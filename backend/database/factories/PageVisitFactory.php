<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageVisit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageVisit>
 */
class PageVisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'visitor_id' => fake()->uuid(),
            'utm_source' => null,
            'visited_on' => now()->toDateString(),
        ];
    }
}
