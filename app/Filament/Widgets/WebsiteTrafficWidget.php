<?php

namespace App\Filament\Widgets;

use App\Models\SiteVisit;
use App\Models\WhatsappClick;
use Filament\Widgets\Widget;

class WebsiteTrafficWidget extends Widget
{
    protected string $view = 'filament.widgets.website-traffic-widget';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $summary = SiteVisit::dashboardSummary();
        $whatsappSummary = WhatsappClick::dashboardSummary();
        $deviceTotal = array_sum($summary['devices']);
        $gaId = config('services.google_analytics.measurement_id');

        return [
            ...$summary,
            ...$whatsappSummary,
            'deviceTotal' => $deviceTotal,
            'gaMeasurementId' => filled($gaId) ? (string) $gaId : null,
            'productionDomain' => 'https://cahayasarangejaya.co.id/',
        ];
    }
}
