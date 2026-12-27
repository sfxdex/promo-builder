<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_env_값으로_최고관리자를_만든다(): void
    {
        config(['builder.admin.email' => 'Admin@Example.com', 'builder.admin.password' => 'seedpass12!']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('seedpass12!', $admin->password));
    }

    public function test_이미_있으면_비밀번호를_바꾸지_않는다(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'original12!']);
        config(['builder.admin.email' => 'admin@example.com', 'builder.admin.password' => 'seedpass12!']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('original12!', User::sole()->password));
    }

    public function test_비밀번호가_없거나_규칙에_맞지_않으면_만들지_않는다(): void
    {
        config(['builder.admin.email' => 'admin@example.com', 'builder.admin.password' => '']);
        $this->seed(DatabaseSeeder::class);

        config(['builder.admin.password' => 'short']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }
}
