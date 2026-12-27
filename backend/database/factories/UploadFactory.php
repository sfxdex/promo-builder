<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Upload>
 */
class UploadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'path' => 'uploads/2027/01/'.Str::random(20).'.jpg',
            'original_name' => 'photo.jpg',
            'size' => 12345,
        ];
    }
}
