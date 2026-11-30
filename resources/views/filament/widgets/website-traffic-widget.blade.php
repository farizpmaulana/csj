<x-filament-widgets::widget>
    <x-filament::section>
        <div>
            <div class="csj-panel-header">
                <div>
                    <h3 class="csj-panel-title">Website Traffic Overview</h3>
                    <p class="csj-panel-subtitle">
                        Built-in visitor summary for public pages (excluding admin panel and search bots).
                    </p>
                </div>
                <span class="csj-status-pill {{ $gaMeasurementId ? 'csj-status-pill--live' : 'csj-status-pill--hidden' }}">
                    @if ($gaMeasurementId)
                        GA4 Connected ({{ $gaMeasurementId }})
                    @else
                        GA4 Optional (Add ID in .env)
                    @endif
                </span>
            </div>

            <div class="csj-traffic-stats csj-traffic-stats--4">
                <div class="csj-traffic-stat">
                    <span class="csj-traffic-label">Visited Today</span>
                    <strong class="csj-traffic-value">{{ number_format($todayVisitors) }} {{ \Illuminate\Support\Str::plural('visitor', $todayVisitors) }}</strong>
                    <span class="csj-traffic-meta">{{ number_format($todayViews) }} page {{ \Illuminate\Support\Str::plural('view', $todayViews) }}</span>
                </div>
                <div class="csj-traffic-stat">
                    <span class="csj-traffic-label">Visited Weekly (7 Days)</span>
                    <strong class="csj-traffic-value">{{ number_format($weeklyVisitors) }} {{ \Illuminate\Support\Str::plural('visitor', $weeklyVisitors) }}</strong>
                    <span class="csj-traffic-meta">{{ number_format($weeklyViews) }} page {{ \Illuminate\Support\Str::plural('view', $weeklyViews) }}</span>
                </div>
                <div class="csj-traffic-stat">
                    <span class="csj-traffic-label">Visited Monthly (30 Days)</span>
                    <strong class="csj-traffic-value">{{ number_format($monthlyVisitors) }} {{ \Illuminate\Support\Str::plural('visitor', $monthlyVisitors) }}</strong>
                    <span class="csj-traffic-meta">{{ number_format($monthlyViews) }} page {{ \Illuminate\Support\Str::plural('view', $monthlyViews) }}</span>
                </div>
                <div class="csj-traffic-stat">
                    <span class="csj-traffic-label">WhatsApp Clicks (30 Days)</span>
                    <strong class="csj-traffic-value">{{ number_format($monthlyWhatsappClicks) }} {{ \Illuminate\Support\Str::plural('click', $monthlyWhatsappClicks) }}</strong>
                    <span class="csj-traffic-meta">{{ number_format($todayWhatsappClicks) }} today &middot; {{ number_format($weeklyWhatsappClicks) }} this week</span>
                </div>
            </div>

            <div class="csj-traffic-details csj-traffic-details--3">
                <div class="csj-traffic-box">
                    <h4 class="csj-traffic-box-title">Most Visited Pages (7 Days)</h4>
                    @if ($topPages !== [])
                        <ul class="csj-traffic-list">
                            @foreach ($topPages as $page)
                                <li>
                                    <span class="csj-traffic-path">{{ $page['path'] }}</span>
                                    <span class="csj-traffic-nums">{{ number_format($page['visitors']) }} visitors &middot; {{ number_format($page['views']) }} views</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="csj-panel-subtitle">No public visits recorded yet.</p>
                    @endif
                </div>

                <div class="csj-traffic-box">
                    <h4 class="csj-traffic-box-title">Visitor Devices (7 Days)</h4>
                    @if ($deviceTotal > 0)
                        <ul class="csj-traffic-list">
                            @foreach ([
                                'Mobile' => $devices['mobile'],
                                'Desktop' => $devices['desktop'],
                                'Tablet' => $devices['tablet'],
                            ] as $deviceLabel => $count)
                                @php
                                    $pct = $deviceTotal > 0 ? round(($count / $deviceTotal) * 100) : 0;
                                @endphp
                                <li>
                                    <span>{{ $deviceLabel }}</span>
                                    <span class="csj-traffic-nums">{{ number_format($count) }} ({{ $pct }}%)</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="csj-panel-subtitle">Device breakdown will appear once visitors browse the site.</p>
                    @endif
                </div>

                <div class="csj-traffic-box">
                    <h4 class="csj-traffic-box-title">Top WhatsApp Inquiries (30 Days)</h4>
                    @if ($topWhatsappTargets !== [])
                        <ul class="csj-traffic-list">
                            @foreach ($topWhatsappTargets as $target)
                                <li>
                                    <span class="csj-traffic-path" title="{{ $target['page_path'] }}">{{ $target['label'] }}</span>
                                    <span class="csj-traffic-nums">{{ number_format($target['clicks']) }} {{ \Illuminate\Support\Str::plural('click', $target['clicks']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="csj-panel-subtitle">WhatsApp lead clicks will appear here once visitors click a consultation button.</p>
                    @endif
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
