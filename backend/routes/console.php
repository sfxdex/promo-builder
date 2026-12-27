<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// 보관 기간이 지난 신청 정보 삭제 (App\Models\Application::prunable)
Schedule::command('model:prune')->daily();

// 시간이 지난 체험판 삭제 (docs/policies/05-trial-mode.md)
Schedule::command('builder:prune-trials')->everyMinute()->withoutOverlapping();
