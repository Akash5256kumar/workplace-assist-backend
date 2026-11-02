<?php

namespace App\Filament\Widgets;

use App\Services\RequestReport;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Which categories are requested most (reports page).
 */
class CategoryBreakdownChart extends ChartWidget
{
    use InteractsWithPageFilters;
    use ReportRange;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 2;

    protected ?string $maxHeight = '260px';

    protected ?string $heading = 'Requests by category';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        [$from, $to] = $this->range(29);
        $byCategory = app(RequestReport::class)->byCategory($from, $to);

        return [
            'datasets' => [[
                'label' => 'Requests',
                'data' => array_values($byCategory),
                'backgroundColor' => '#848688',
                'borderRadius' => 6,
            ]],
            'labels' => array_keys($byCategory),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
