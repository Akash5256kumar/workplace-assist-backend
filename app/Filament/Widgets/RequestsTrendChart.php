<?php

namespace App\Filament\Widgets;

use App\Services\RequestReport;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Daily / weekly / monthly request counts (FR-31).
 */
class RequestsTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;
    use ReportRange;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 2;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return $this->isReport() ? 'Requests ('.$this->period().')' : 'Requests, last 14 days';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        [$from, $to] = $this->range(13);
        $series = app(RequestReport::class)->series($from, $to, $this->isReport() ? $this->period() : 'daily');

        return [
            'datasets' => [[
                'label' => 'Requests',
                'data' => $series['data'],
                'backgroundColor' => '#F58634',
                'borderRadius' => 6,
            ]],
            'labels' => $series['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
