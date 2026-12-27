<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** 시간이 지난 체험판 계정과 그 계정이 만든 것을 모두 지워요. 일반 회원은 건드리지 않아요. (docs/policies/05-trial-mode.md) */
class PruneTrialsCommand extends Command
{
    protected $signature = 'builder:prune-trials';

    protected $description = 'Delete expired trial accounts with their pages, applications and uploaded files';

    public function handle(): int
    {
        $count = 0;

        User::expiredTrial()->each(function (User $user) use (&$count) {
            $user->pages()->pluck('slug')->each(fn (string $slug) => Cache::forget(Page::cacheKey($slug)));
            Storage::disk('public')->deleteDirectory(self::uploadDirectory($user->id));

            // 페이지, 섹션, 신청, 방문 기록, 이미지 기록은 외래키 cascade 로 같이 지워져요.
            $user->delete();
            $count++;
        });

        $this->info("pruned: {$count}");

        return self::SUCCESS;
    }

    public static function uploadDirectory(int $userId): string
    {
        return 'trial/'.$userId;
    }
}
