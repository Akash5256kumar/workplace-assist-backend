<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\PendingRequestsTable;
use App\Filament\Widgets\RequestStatsOverview;
use App\Filament\Widgets\RequestsTrendChart;
use App\Filament\Widgets\StatusBreakdownChart;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Today at a glance (FR-26).
 */
class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            RequestStatsOverview::class,
            RequestsTrendChart::class,
            StatusBreakdownChart::class,
            PendingRequestsTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 3;
    }
}
