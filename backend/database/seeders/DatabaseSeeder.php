<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

/** .env 의 ADMIN_EMAIL, ADMIN_PASSWORD 로 최고관리자를 만들어요. 이미 있으면 비밀번호를 바꾸지 않고 그대로 둬요. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('builder.admin.email')));
        $password = (string) config('builder.admin.password');

        if ($email === '' || $password === '') {
            $this->command?->warn(__('builder.seed.admin_skipped'));

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->info(__('builder.seed.admin_exists', ['email' => $email]));

            return;
        }

        if (Validator::make(['password' => $password], ['password' => [RegisterRequest::passwordRule()]])->fails()) {
            $this->command?->error(__('builder.seed.admin_invalid_password'));

            return;
        }

        $admin = new User;
        $admin->forceFill([
            'nickname' => __('builder.seed.admin_nickname'),
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
        ])->save();

        $this->command?->info(__('builder.seed.admin_created', ['email' => $email]));
    }
}
