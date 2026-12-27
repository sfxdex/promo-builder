<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Database\Seeders\SamplePageSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** 최고관리자는 이 명령어로만 만들어요. 비밀번호는 화면에 안 보이게 받고 파일에 남기지 않아요. */
class CreateAdminCommand extends Command
{
    protected $signature = 'builder:create-admin {--with-sample : Also create the sample promotion page}';

    protected $description = 'Create a super admin account (docs/policies/01-signup.md)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->ask(__('builder.commands.create_admin.ask_email'))));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error(__('builder.commands.create_admin.invalid_email'));

            return self::FAILURE;
        }

        $existing = User::firstWhere('email', $email);

        if ($existing) {
            if (! $this->confirm(__('builder.commands.create_admin.confirm_promote'))) {
                return self::FAILURE;
            }

            $existing->forceFill(['is_admin' => true])->save();
            $this->info(__('builder.commands.create_admin.promoted'));

            return self::SUCCESS;
        }

        $nickname = trim((string) $this->ask(__('builder.commands.create_admin.ask_nickname')));
        $password = (string) $this->secret(__('builder.commands.create_admin.ask_password'));
        $confirmation = (string) $this->secret(__('builder.commands.create_admin.ask_password_confirmation'));

        $validator = Validator::make(
            ['nickname' => $nickname, 'password' => $password, 'password_confirmation' => $confirmation],
            ['nickname' => ['required', 'min:2', 'max:20'], 'password' => ['required', 'confirmed', RegisterRequest::passwordRule()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'email' => $email,
            'nickname' => $nickname,
            'password' => $password,
            'email_verified_at' => now(),
            'is_admin' => true,
        ])->save();

        if ($this->option('with-sample')) {
            app()->call([app(SamplePageSeeder::class), 'run'], ['user' => $user]);
            $this->info(__('builder.commands.create_admin.sample_created'));
        }

        $this->info(__('builder.commands.create_admin.created'));

        return self::SUCCESS;
    }
}
