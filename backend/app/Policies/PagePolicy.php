<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * 페이지는 만든 사람만 보고 고칠 수 있어요.
 * 나중에 여러 사람이 쓰게 되면(팀, 권한) 여기만 고치면 돼요.
 */
class PagePolicy
{
    public function view(User $user, Page $page): bool
    {
        return $user->id === $page->user_id;
    }

    public function update(User $user, Page $page): bool
    {
        return $user->id === $page->user_id;
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->id === $page->user_id;
    }
}
