<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Application;
use App\Models\Page;
use App\Models\PageVisit;
use App\Support\ConversionRate;

/**
 * 페이지 접속/신청 통계.
 * 친구가 제일 궁금해하는 "어느 SNS 광고에서 몇 명이 들어와서 몇 명이 신청했나"를 계산해요.
 */
class PageStatsService
{
    public function forPage(Page $page, int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $visits = PageVisit::where('page_id', $page->id)
            ->where('visited_on', '>=', $from->toDateString());

        $applications = Application::where('page_id', $page->id)
            ->where('created_at', '>=', $from);

        $totalVisits = (clone $visits)->count();
        $uniqueVisitors = (clone $visits)->distinct()->count('visitor_id');
        $totalApplications = (clone $applications)->count();

        return [
            'days' => $days,
            'from' => $from->toDateString(),
            'to' => now()->toDateString(),
            'total' => [
                'visits' => $totalVisits,
                'unique_visitors' => $uniqueVisitors,
                'applications' => $totalApplications,
                'conversion_rate' => ConversionRate::percent($totalApplications, $uniqueVisitors),
            ],
            'by_source' => $this->bySource(clone $visits, clone $applications),
            'daily' => $this->daily(clone $visits, clone $applications, $days),
        ];
    }

    /** 유입 경로(utm_source)별 방문, 신청, 전환율 */
    private function bySource($visits, $applications): array
    {
        $visitRows = $visits
            ->selectRaw('utm_source, COUNT(*) as visits, COUNT(DISTINCT visitor_id) as unique_visitors')
            ->groupBy('utm_source')
            ->get();

        $applicationCounts = $applications
            ->selectRaw('utm_source, COUNT(*) as applications')
            ->groupBy('utm_source')
            ->pluck('applications', 'utm_source');

        $result = [];
        $seen = [];

        foreach ($visitRows as $row) {
            // utm_source 가 없으면 직접 유입. 화면 이름은 프론트(format.js sourceLabel)가 정해요.
            $source = $row->utm_source;
            $applied = (int) ($applicationCounts[$row->utm_source ?? ''] ?? 0);

            $result[] = [
                'source' => $source,
                'visits' => (int) $row->visits,
                'unique_visitors' => (int) $row->unique_visitors,
                'applications' => $applied,
                'conversion_rate' => ConversionRate::percent($applied, (int) $row->unique_visitors),
            ];
            $seen[$row->utm_source ?? ''] = true;
        }

        // 방문 기록 없이 들어온 신청도 경로별 합계에 넣어요. (방문 0, 상단 신청 수와 합이 맞게)
        foreach ($applicationCounts as $source => $applied) {
            if (! isset($seen[$source])) {
                $result[] = [
                    'source' => $source === '' ? null : $source,
                    'visits' => 0,
                    'unique_visitors' => 0,
                    'applications' => (int) $applied,
                    'conversion_rate' => 0.0,
                ];
            }
        }

        // 방문이 많은 순서로 정렬
        usort($result, fn ($a, $b) => $b['visits'] <=> $a['visits']);

        return $result;
    }

    /** 날짜별 방문, 신청. 기록이 없는 날도 0 으로 채워요. */
    private function daily($visits, $applications, int $days): array
    {
        $visitRows = $visits
            ->selectRaw('visited_on, COUNT(*) as visits, COUNT(DISTINCT visitor_id) as unique_visitors')
            ->groupBy('visited_on')
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->visited_on, 0, 10));

        $applicationRows = $applications
            ->selectRaw('DATE(created_at) as date, COUNT(*) as applications')
            ->groupBy('date')
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->date, 0, 10));

        $result = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();

            $result[] = [
                'date' => $date,
                'visits' => (int) ($visitRows[$date]->visits ?? 0),
                'unique_visitors' => (int) ($visitRows[$date]->unique_visitors ?? 0),
                'applications' => (int) ($applicationRows[$date]->applications ?? 0),
            ];
        }

        return $result;
    }
}
