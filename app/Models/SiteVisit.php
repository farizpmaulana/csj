<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SiteVisit extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'visit_date',
        'visitor_hash',
        'path',
        'device_type',
        'hits',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'hits' => 'integer',
        ];
    }

    /**
     * Record a page hit without storing raw IP addresses.
     */
    public static function recordHit(string $ip, string $userAgent, string $path): void
    {
        $visitDate = now()->toDateString();
        $normalizedPath = '/'.ltrim($path, '/');
        if (strlen($normalizedPath) > 255) {
            $normalizedPath = substr($normalizedPath, 0, 255);
        }

        $visitorHash = static::visitorHashFor($ip, $userAgent);
        $deviceType = static::detectDeviceType($userAgent);

        $updated = static::query()
            ->where('visit_date', $visitDate)
            ->where('visitor_hash', $visitorHash)
            ->where('path', $normalizedPath)
            ->increment('hits', 1, ['updated_at' => now()]);

        if ($updated === 0) {
            static::query()->insertOrIgnore([
                'visit_date' => $visitDate,
                'visitor_hash' => $visitorHash,
                'path' => $normalizedPath,
                'device_type' => $deviceType,
                'hits' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public static function detectDeviceType(string $userAgent): string
    {
        $ua = strtolower($userAgent);

        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            return 'tablet';
        }

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * Aggregate traffic metrics for the CMS dashboard widget.
     *
     * @return array{
     *     todayVisitors: int,
     *     todayViews: int,
     *     weeklyVisitors: int,
     *     weeklyViews: int,
     *     monthlyVisitors: int,
     *     monthlyViews: int,
     *     topPages: array<int, array{path: string, visitors: int, views: int}>,
     *     devices: array<string, int>,
     * }
     */
    public static function dashboardSummary(): array
    {
        $today = Carbon::today()->toDateString();
        $weekStart = Carbon::today()->subDays(6)->toDateString();
        $monthStart = Carbon::today()->subDays(29)->toDateString();

        $todayStats = static::query()
            ->where('visit_date', $today)
            ->selectRaw('COUNT(DISTINCT visitor_hash) as visitors, COALESCE(SUM(hits), 0) as views')
            ->first();

        $weeklyStats = static::query()
            ->where('visit_date', '>=', $weekStart)
            ->selectRaw('COUNT(DISTINCT visitor_hash) as visitors, COALESCE(SUM(hits), 0) as views')
            ->first();

        $monthlyStats = static::query()
            ->where('visit_date', '>=', $monthStart)
            ->selectRaw('COUNT(DISTINCT visitor_hash) as visitors, COALESCE(SUM(hits), 0) as views')
            ->first();

        $topPages = static::query()
            ->where('visit_date', '>=', $weekStart)
            ->select('path', DB::raw('COUNT(DISTINCT visitor_hash) as visitors'), DB::raw('SUM(hits) as views'))
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'path' => (string) $row->path,
                'visitors' => (int) $row->visitors,
                'views' => (int) $row->views,
            ])
            ->all();

        $deviceRows = static::query()
            ->where('visit_date', '>=', $weekStart)
            ->select('device_type', DB::raw('COUNT(DISTINCT visitor_hash) as visitors'))
            ->groupBy('device_type')
            ->pluck('visitors', 'device_type');

        $devices = [
            'mobile' => (int) ($deviceRows['mobile'] ?? 0),
            'desktop' => (int) ($deviceRows['desktop'] ?? 0),
            'tablet' => (int) ($deviceRows['tablet'] ?? 0),
        ];

        return [
            'todayVisitors' => (int) ($todayStats?->visitors ?? 0),
            'todayViews' => (int) ($todayStats?->views ?? 0),
            'weeklyVisitors' => (int) ($weeklyStats?->visitors ?? 0),
            'weeklyViews' => (int) ($weeklyStats?->views ?? 0),
            'monthlyVisitors' => (int) ($monthlyStats?->visitors ?? 0),
            'monthlyViews' => (int) ($monthlyStats?->views ?? 0),
            'topPages' => $topPages,
            'devices' => $devices,
        ];
    }

    public static function visitorHashFor(string $ip, string $userAgent): string
    {
        return hash_hmac('sha256', $ip.'|'.$userAgent, (string) config('app.key'));
    }

    /**
     * Build a continuous daily unique-visitor and page-view series.
     *
     * @return array{labels: list<string>, visitors: list<int>, views: list<int>}
     */
    public static function dailyTrend(int $days = 7): array
    {
        $days = max(1, min($days, 90));
        $startDate = Carbon::today()->subDays($days - 1);

        $rows = static::query()
            ->where('visit_date', '>=', $startDate->toDateString())
            ->select(
                'visit_date',
                DB::raw('COUNT(DISTINCT visitor_hash) as visitors'),
                DB::raw('COALESCE(SUM(hits), 0) as views'),
            )
            ->groupBy('visit_date')
            ->get()
            ->keyBy(fn ($row): string => substr((string) $row->visit_date, 0, 10));

        $labels = [];
        $visitors = [];
        $views = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $startDate->copy()->addDays($offset);
            $key = $date->toDateString();
            $row = $rows->get($key);

            $labels[] = $date->format('M j');
            $visitors[] = (int) ($row?->visitors ?? 0);
            $views[] = (int) ($row?->views ?? 0);
        }

        return [
            'labels' => $labels,
            'visitors' => $visitors,
            'views' => $views,
        ];
    }

    /**
     * Compare catalog/product views and WhatsApp clicks across visible partners.
     *
     * @return array{labels: list<string>, views: list<int>, whatsappClicks: list<int>}
     */
    public static function partnerTrafficBreakdown(int $days = 30): array
    {
        $days = max(1, min($days, 90));
        $startDate = Carbon::today()->subDays($days - 1)->toDateString();

        $brands = Brand::query()
            ->visible()
            ->ordered()
            ->get(['slug', 'name']);

        $viewCounts = array_fill_keys($brands->pluck('slug')->all(), 0);

        $visitRows = static::query()
            ->where('visit_date', '>=', $startDate)
            ->where('path', 'like', '/products%')
            ->select('path', DB::raw('COALESCE(SUM(hits), 0) as total_views'))
            ->groupBy('path')
            ->get();

        foreach ($visitRows as $row) {
            $views = (int) $row->total_views;
            $matchedBrands = static::extractBrandSlugsFromPath((string) $row->path);

            foreach ($matchedBrands as $brandSlug) {
                if (array_key_exists($brandSlug, $viewCounts)) {
                    $viewCounts[$brandSlug] += $views;
                }
            }
        }

        $clickCounts = WhatsappClick::brandClickTotals($days);

        $labels = [];
        $views = [];
        $whatsappClicks = [];

        foreach ($brands as $brand) {
            $labels[] = $brand->name;
            $views[] = $viewCounts[$brand->slug] ?? 0;
            $whatsappClicks[] = $clickCounts[$brand->slug] ?? 0;
        }

        return [
            'labels' => $labels,
            'views' => $views,
            'whatsappClicks' => $whatsappClicks,
        ];
    }

    /**
     * @return list<string>
     */
    protected static function extractBrandSlugsFromPath(string $path): array
    {
        $parsedPath = trim((string) parse_url($path, PHP_URL_PATH), '/');
        $segments = $parsedPath === '' ? [] : explode('/', $parsedPath);

        if (($segments[0] ?? null) === 'products' && isset($segments[1]) && $segments[1] !== '') {
            return [$segments[1]];
        }

        $queryString = (string) parse_url($path, PHP_URL_QUERY);
        if ($queryString === '') {
            return [];
        }

        parse_str($queryString, $query);
        $brandParam = $query['brand'] ?? null;

        if (is_string($brandParam) && $brandParam !== '') {
            return array_values(array_filter(array_unique(explode(',', $brandParam))));
        }

        if (is_array($brandParam)) {
            return array_values(array_filter(array_unique(array_map('strval', $brandParam))));
        }

        return [];
    }

    public static function isBotUserAgent(string $userAgent): bool
    {
        if (trim($userAgent) === '') {
            return true;
        }

        $ua = strtolower($userAgent);

        return Str::contains($ua, [
            'bot',
            'crawl',
            'spider',
            'slurp',
            'headless',
            'lighthouse',
            'curl/',
            'wget/',
            'python-requests',
            'postman',
        ]);
    }
}
