<?php

declare(strict_types=1);

namespace App\Support;

/** 전환율(%) = 신청 수 / 순방문자 수 * 100. 대시보드와 통계가 같은 계산을 쓰게 한 곳에 둬요. */
final class ConversionRate
{
    public static function percent(int $applications, int $uniqueVisitors): float
    {
        if ($uniqueVisitors === 0) {
            return 0.0;
        }

        return round($applications / $uniqueVisitors * 100, 1);
    }
}
