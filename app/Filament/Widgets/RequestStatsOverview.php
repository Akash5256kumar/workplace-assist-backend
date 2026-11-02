<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Services\RequestReport;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Totals, status counts and average response times (FR-26).
 */
class RequestStatsOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use ReportRange;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected static bool $isLazy = false;

    protected function getHeading(): ?string
    {
        return $this->isReport() ? 'Selected period' : 'Today';
    }

    protected function getStats(): array
    {
        [$from, $to] = $this->range();
        $summary = app(RequestReport::class)->summary($from, $to);
        $count = fn (RequestStatus $status): int => $summary['counts'][$status->value];

        return [
            Stat::make('Total requests', $summary['total'])->icon(Heroicon::OutlinedInboxStack),
            Stat::make('Pending', $count(RequestStatus::Pending))->color('warning')->icon(Heroicon::OutlinedClock),
            Stat::make('Accepted', $count(RequestStatus::Accepted))->color('primary')->icon(Heroicon::OutlinedHandThumbUp),
            Stat::make('Completed', $count(RequestStatus::Completed))->color('success')->icon(Heroicon::OutlinedCheckCircle),
            Stat::make('Declined', $count(RequestStatus::Declined))->color('danger')->icon(Heroicon::OutlinedNoSymbol),
            Stat::make('Cancelled', $count(RequestStatus::Cancelled))->color('gray')->icon(Heroicon::OutlinedXCircle),
            Stat::make('Avg. acceptance time', RequestReport::humanDuration($summary['avgAcceptSeconds']))
                ->description('Sent → accepted')
                ->icon(Heroicon::OutlinedBolt),
            Stat::make('Avg. completion time', RequestReport::humanDuration($summary['avgCompleteSeconds']))
                ->description('Sent → completed')
                ->icon(Heroicon::OutlinedFlag),
        ];
    }
}
