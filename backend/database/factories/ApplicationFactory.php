<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Application;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        $phone = '010'.fake()->unique()->numerify('########');

        return [
            'page_id' => Page::factory(),
            'name' => fake()->name(),
            'phone' => $phone,
            'phone_hash' => Application::hashPhone($phone),
            'utm_source' => null,
            'agreed_at' => now(),
        ];
    }
}
