<?php

namespace App\Filament\Widgets;

use Carbon\CarbonImmutable;

/**
 * Turns the Reports page filters into a date range. Without filters (the
 * Dashboard) widgets show today, or the last 14 days for trend charts.
 */
trait ReportRange
{
    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function range(int $defaultDays = 0): array
    {
        $from = $this->pageFilters['from'] ?? null;
        $until = $this->pageFilters['until'] ?? null;
        if ($from === null && $until === null) {
            return [CarbonImmutable::today()->subDays($defaultDays), CarbonImmutable::now()];
        }

        return [
            $from ? CarbonImmutable::parse($from)->startOfDay() : CarbonImmutable::today()->subDays(29),
            $until ? CarbonImmutable::parse($until)->endOfDay() : CarbonImmutable::now(),
        ];
    }

    protected function period(): string
    {
        return $this->pageFilters['period'] ?? 'daily';
    }

    protected function isReport(): bool
    {
        return $this->pageFilters !== null;
    }
}
