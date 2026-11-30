<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use Filament\Widgets\ChartWidget;

class PartnerPopularityChartWidget extends ChartWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    public ?string $filter = '30';

    protected ?string $heading = 'Partner Interest & Inquiries';

    protected ?string $description = 'Catalog/product views and WhatsApp clicks per partner.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '7' => 'Last 7 days',
            '30' => 'Last 30 days',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = (int) ($this->filter ?? '30');
        if (! in_array($days, [7, 30], true)) {
            $days = 30;
        }

        $breakdown = SiteVisit::partnerTrafficBreakdown($days);

        return [
            'datasets' => [
                [
                    'label' => 'Page Views',
                    'data' => $breakdown['views'],
                    'backgroundColor' => '#022e54',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'WhatsApp Clicks',
                    'data' => $breakdown['whatsappClicks'],
                    'backgroundColor' => '#16a34a',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $breakdown['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
