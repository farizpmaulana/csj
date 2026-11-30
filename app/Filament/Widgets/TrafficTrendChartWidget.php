<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use Filament\Widgets\ChartWidget;

class TrafficTrendChartWidget extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 2,
    ];

    public ?string $filter = '7';

    protected ?string $heading = 'Daily & Weekly Traffic Trend';

    protected ?string $description = 'Unique visitors vs. total page views across public pages.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '7' => 'Last 7 days',
            '14' => 'Last 14 days',
            '30' => 'Last 30 days',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = (int) ($this->filter ?? '7');
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 7;
        }

        $trend = SiteVisit::dailyTrend($days);

        return [
            'datasets' => [
                [
                    'label' => 'Unique Visitors',
                    'data' => $trend['visitors'],
                    'borderColor' => '#022e54',
                    'backgroundColor' => 'rgba(2, 46, 84, 0.14)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Page Views',
                    'data' => $trend['views'],
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.12)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $trend['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
