<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CategoryBreakdownChart;
use App\Filament\Widgets\RequestStatsOverview;
use App\Filament\Widgets\RequestsTrendChart;
use App\Filament\Widgets\StatusBreakdownChart;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Daily / weekly / monthly counts, status breakdown and response times for a
 * chosen period (FR-31).
 */
class Reports extends BaseDashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'reports';

    protected static ?string $title = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Requests';

    protected static ?int $navigationSort = 2;

    public function mount(): void
    {
        $this->filters ??= [
            'from' => now()->subDays(29)->toDateString(),
            'until' => now()->toDateString(),
            'period' => 'daily',
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(3)
                ->schema([
                    DatePicker::make('from')->maxDate(fn ($get) => $get('until') ?: now()),
                    DatePicker::make('until')->minDate(fn ($get) => $get('from'))->maxDate(now()),
                    ToggleButtons::make('period')
                        ->options(['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'])
                        ->inline()
                        ->default('daily'),
                ]),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            RequestStatsOverview::class,
            RequestsTrendChart::class,
            StatusBreakdownChart::class,
            CategoryBreakdownChart::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 3;
    }
}
