<?php

declare(strict_types=1);

namespace App\Providers;

use App\Builder\SectionTypeRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 앱 전체에서 같은 레지스트리 하나를 쓰도록 싱글톤으로 등록해요.
        $this->app->singleton(SectionTypeRegistry::class, function () {
            return new SectionTypeRegistry(config('builder.section_types'));
        });
    }

    public function boot(): void
    {
        // 최고관리자는 모든 권한 검사를 통과해요. 일반 회원은 Policy 가 "내 것인지" 판단해요.
        // (docs/policies/01-signup.md "회원 구분")
        Gate::before(fn (User $user) => $user->is_admin ? true : null);
    }
}
