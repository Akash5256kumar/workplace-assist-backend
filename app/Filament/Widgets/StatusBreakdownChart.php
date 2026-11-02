<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Services\RequestReport;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Request status breakdown (FR-31).
 */
class StatusBreakdownChart extends ChartWidget
{
    use InteractsWithPageFilters;
    use ReportRange;

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    private const COLORS = [
        'pending' => '#E6A23C',
        'accepted' => '#F58634',
        'completed' => '#16A36A',
        'declined' => '#D64545',
        'cancelled' => '#848688',
    ];

    public function getHeading(): string
    {
        return $this->isReport() ? 'Status breakdown' : 'Status, last 14 days';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        [$from, $to] = $this->range(13);
        $counts = app(RequestReport::class)->summary($from, $to)['counts'];

        return [
            'datasets' => [[
                'data' => array_values($counts),
                'backgroundColor' => array_values(self::COLORS),
            ]],
            'labels' => array_map(fn (string $value): string => RequestStatus::from($value)->getLabel(), array_keys($counts)),
        ];
    }
}
