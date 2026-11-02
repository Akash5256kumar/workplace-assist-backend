<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Admin dashboard and report figures (FR-26, FR-31). Computed in PHP over the
 * period's rows so it works the same on MySQL and SQLite (pilot volumes).
 */
class RequestReport
{
    /**
     * @return array{total: int, counts: array<string, int>, avgAcceptSeconds: ?int, avgCompleteSeconds: ?int}
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = $this->rows($from, $to);
        $counts = [];
        foreach (RequestStatus::cases() as $status) {
            $counts[$status->value] = $rows->where('status', $status)->count();
        }

        return [
            'total' => $rows->count(),
            'counts' => $counts,
            'avgAcceptSeconds' => $this->average($rows->whereNotNull('accepted_at'), 'accepted_at'),
            'avgCompleteSeconds' => $this->average($rows->whereNotNull('completed_at'), 'completed_at'),
        ];
    }

    /**
     * Request counts per day / ISO week / month.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    public function series(CarbonInterface $from, CarbonInterface $to, string $period = 'daily'): array
    {
        $rows = $this->rows($from, $to);
        $cursor = CarbonImmutable::parse($from)->startOf($this->unit($period));
        $end = CarbonImmutable::parse($to);
        $labels = [];
        $data = [];
        while ($cursor <= $end) {
            $next = $cursor->add(1, $this->unit($period));
            $labels[] = match ($period) {
                'monthly' => $cursor->format('M Y'),
                'weekly' => $cursor->format('d M'),
                default => $cursor->format('d M'),
            };
            $data[] = $rows->filter(fn (ServiceRequest $r) => $r->created_at >= $cursor && $r->created_at < $next)->count();
            $cursor = $next;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * @return array<string, int> English category name => count, busiest first.
     */
    public function byCategory(CarbonInterface $from, CarbonInterface $to): array
    {
        return $this->rows($from, $to)
            ->load('category')
            ->groupBy(fn (ServiceRequest $r): string => $r->category->name['en'] ?? '—')
            ->map->count()
            ->sortDesc()
            ->all();
    }

    /**
     * @return Collection<int, ServiceRequest>
     */
    private function rows(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return ServiceRequest::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'category_id', 'status', 'created_at', 'accepted_at', 'completed_at']);
    }

    /**
     * @param  Collection<int, ServiceRequest>  $rows
     */
    private function average(Collection $rows, string $column): ?int
    {
        if ($rows->isEmpty()) {
            return null;
        }

        return (int) round($rows->avg(fn (ServiceRequest $r) => $r->created_at->diffInSeconds($r->{$column})));
    }

    private function unit(string $period): string
    {
        return match ($period) {
            'monthly' => 'month',
            'weekly' => 'week',
            default => 'day',
        };
    }

    public static function humanDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        if ($seconds < 60) {
            return "{$seconds}s";
        }
        if ($seconds < 3600) {
            return intdiv($seconds, 60).' min';
        }

        return intdiv($seconds, 3600).' h '.intdiv($seconds % 3600, 60).' min';
    }
}
