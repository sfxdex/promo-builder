<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Application;
use App\Models\Page;
use App\Models\PageVisit;
use App\Models\User;
use App\Support\ConversionRate;
use Illuminate\Support\Carbon;

/**
 * 관리자 첫 화면(대시보드)에 보여줄 숫자들.
 * 내 모든 페이지를 합쳐서 "최근 N일"과 "그 전 N일"을 비교해요.
 */
class DashboardService
{
    public function forUser(User $user, int $days): array
    {
        $pageIds = Page::where('user_id', $user->id)->pluck('id');

        $from = now()->subDays($days - 1)->startOfDay();
        $previousFrom = $from->copy()->subDays($days);

        $current = $this->totals($pageIds, $from, now());
        $previous = $this->totals($pageIds, $previousFrom, $from->copy()->subSecond());

        return [
            'days' => $days,
            'pages' => [
                'total' => $pageIds->count(),
                'published' => Page::whereIn('id', $pageIds)->where('status', Page::STATUS_PUBLISHED)->count(),
            ],
            'visits' => $this->withChange($current['visits'], $previous['visits']),
            'unique_visitors' => $this->withChange($current['unique_visitors'], $previous['unique_visitors']),
            'applications' => $this->withChange($current['applications'], $previous['applications']),
            'conversion_rate' => ConversionRate::percent($current['applications'], $current['unique_visitors']),
            'daily' => $this->daily($pageIds, $days),
            'top_pages' => $this->topPages($pageIds, $from),
            'recent_applications' => $this->recentApplications($pageIds),
        ];
    }

    private function totals($pageIds, Carbon $from, Carbon $to): array
    {
        $visits = PageVisit::whereIn('page_id', $pageIds)
            ->whereBetween('visited_on', [$from->toDateString(), $to->toDateString()]);

        return [
            'visits' => (clone $visits)->count(),
            'unique_visitors' => (clone $visits)->distinct()->count('visitor_id'),
            'applications' => Application::whereIn('page_id', $pageIds)
                ->whereBetween('created_at', [$from, $to])
                ->count(),
        ];
    }

    /** 숫자와 함께 지난 기간 대비 증감률(%)을 붙여요. 지난 기간이 0 이면 증감률은 null */
    private function withChange(int $current, int $previous): array
    {
        return [
            'value' => $current,
            'previous' => $previous,
            'change_rate' => $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null,
        ];
    }

    /** 날짜별 방문, 신청 (기록 없는 날은 0) */
    private function daily($pageIds, int $days): array
    {
        $from = now()->subDays($days - 1)->toDateString();

        $visits = PageVisit::whereIn('page_id', $pageIds)
            ->where('visited_on', '>=', $from)
            ->selectRaw('visited_on, COUNT(*) as visits')
            ->groupBy('visited_on')
            ->pluck('visits', 'visited_on')
            ->mapWithKeys(fn ($count, $date) => [substr((string) $date, 0, 10) => (int) $count]);

        $applications = Application::whereIn('page_id', $pageIds)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as applications')
            ->groupBy('date')
            ->pluck('applications', 'date')
            ->mapWithKeys(fn ($count, $date) => [substr((string) $date, 0, 10) => (int) $count]);

        $result = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $result[] = [
                'date' => $date,
                'visits' => $visits[$date] ?? 0,
                'applications' => $applications[$date] ?? 0,
            ];
        }

        return $result;
    }

    /** 방문이 많은 페이지 5개. 전환율은 통계 화면과 같은 기준(신청 / 순방문자)이에요. */
    private function topPages($pageIds, Carbon $from): array
    {
        $uniqueVisitors = PageVisit::whereIn('page_id', $pageIds)
            ->where('visited_on', '>=', $from->toDateString())
            ->selectRaw('page_id, COUNT(DISTINCT visitor_id) as unique_visitors')
            ->groupBy('page_id')
            ->pluck('unique_visitors', 'page_id');

        return Page::whereIn('id', $pageIds)
            ->withCount([
                'visits' => fn ($query) => $query->where('visited_on', '>=', $from->toDateString()),
                'applications' => fn ($query) => $query->where('created_at', '>=', $from),
            ])
            ->orderByDesc('visits_count')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'status' => $page->status,
                'visits' => (int) $page->visits_count,
                'unique_visitors' => (int) ($uniqueVisitors[$page->id] ?? 0),
                'applications' => (int) $page->applications_count,
                'conversion_rate' => ConversionRate::percent((int) $page->applications_count, (int) ($uniqueVisitors[$page->id] ?? 0)),
            ])
            ->all();
    }

    /**
     * 최근 신청 5건. 대시보드는 여러 사람이 볼 수 있는 화면이라
     * 이름과 전화번호를 가려서 보내요. (전체 정보는 신청 목록 화면에서)
     */
    private function recentApplications($pageIds): array
    {
        return Application::whereIn('page_id', $pageIds)
            ->with('page:id,title')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Application $application) => [
                'id' => $application->id,
                'page_id' => $application->page_id,
                'page_title' => $application->page->title,
                'name' => self::maskName($application->name),
                'phone' => self::maskPhone($application->phone),
                'utm_source' => $application->utm_source,
                'created_at' => $application->created_at,
            ])
            ->all();
    }

    /** 홍길동 -> 홍*동, 김철 -> 김*, 이 -> 이 */
    public static function maskName(string $name): string
    {
        $length = mb_strlen($name);

        if ($length <= 1) {
            return $name;
        }

        if ($length === 2) {
            return mb_substr($name, 0, 1).'*';
        }

        return mb_substr($name, 0, 1).str_repeat('*', $length - 2).mb_substr($name, -1);
    }

    /** 01012345678 -> 010-****-5678 */
    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        return substr($digits, 0, 3).'-****-'.substr($digits, -4);
    }
}
