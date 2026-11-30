<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WhatsappClick extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'click_date',
        'visitor_hash',
        'page_path',
        'brand_slug',
        'product_slug',
        'source_label',
        'clicks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'click_date' => 'date',
            'clicks' => 'integer',
        ];
    }

    /**
     * Record a WhatsApp CTA click without storing raw IP addresses.
     */
    public static function recordClick(
        string $ip,
        string $userAgent,
        string $pagePath,
        ?string $sourceLabel = null,
        ?string $brandSlug = null,
        ?string $productSlug = null,
    ): void {
        if (SiteVisit::isBotUserAgent($userAgent) && ! str_contains($userAgent, 'Symfony')) {
            return;
        }

        $clickDate = now()->toDateString();
        $normalizedPath = static::normalizePath($pagePath);
        $normalizedSource = static::normalizeSegment($sourceLabel, 64) ?? 'general';
        [$inferredBrand, $inferredProduct] = static::inferCatalogSlugs($normalizedPath);

        $resolvedBrand = static::normalizeSegment($brandSlug, 120) ?? $inferredBrand;
        $resolvedProduct = static::normalizeSegment($productSlug, 120) ?? $inferredProduct;
        $visitorHash = SiteVisit::visitorHashFor($ip, $userAgent);

        $updated = static::query()
            ->where('click_date', $clickDate)
            ->where('visitor_hash', $visitorHash)
            ->where('page_path', $normalizedPath)
            ->where('source_label', $normalizedSource)
            ->increment('clicks', 1, ['updated_at' => now()]);

        if ($updated === 0) {
            static::query()->insertOrIgnore([
                'click_date' => $clickDate,
                'visitor_hash' => $visitorHash,
                'page_path' => $normalizedPath,
                'brand_slug' => $resolvedBrand,
                'product_slug' => $resolvedProduct,
                'source_label' => $normalizedSource,
                'clicks' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Aggregate WhatsApp click totals and top targets for the CMS dashboard.
     *
     * @return array{
     *     todayWhatsappClicks: int,
     *     weeklyWhatsappClicks: int,
     *     monthlyWhatsappClicks: int,
     *     topWhatsappTargets: array<int, array{label: string, page_path: string, clicks: int}>,
     * }
     */
    public static function dashboardSummary(): array
    {
        $today = Carbon::today()->toDateString();
        $weekStart = Carbon::today()->subDays(6)->toDateString();
        $monthStart = Carbon::today()->subDays(29)->toDateString();

        $todayClicks = (int) static::query()
            ->where('click_date', $today)
            ->sum('clicks');

        $weeklyClicks = (int) static::query()
            ->where('click_date', '>=', $weekStart)
            ->sum('clicks');

        $monthlyClicks = (int) static::query()
            ->where('click_date', '>=', $monthStart)
            ->sum('clicks');

        $topTargets = static::query()
            ->where('click_date', '>=', $monthStart)
            ->select('page_path', 'brand_slug', 'product_slug', DB::raw('SUM(clicks) as total_clicks'))
            ->groupBy('page_path', 'brand_slug', 'product_slug')
            ->orderByDesc('total_clicks')
            ->limit(5)
            ->get()
            ->map(function ($row): array {
                $pagePath = (string) $row->page_path;
                $brandSlug = $row->brand_slug ? (string) $row->brand_slug : null;
                $productSlug = $row->product_slug ? (string) $row->product_slug : null;

                return [
                    'label' => static::formatTargetLabel($pagePath, $brandSlug, $productSlug),
                    'page_path' => $pagePath,
                    'clicks' => (int) $row->total_clicks,
                ];
            })
            ->all();

        return [
            'todayWhatsappClicks' => $todayClicks,
            'weeklyWhatsappClicks' => $weeklyClicks,
            'monthlyWhatsappClicks' => $monthlyClicks,
            'topWhatsappTargets' => $topTargets,
        ];
    }

    /**
     * Total WhatsApp clicks grouped by brand slug for the given day window.
     *
     * @return array<string, int>
     */
    public static function brandClickTotals(int $days = 30): array
    {
        $startDate = Carbon::today()->subDays(max(0, $days - 1))->toDateString();

        return static::query()
            ->where('click_date', '>=', $startDate)
            ->whereNotNull('brand_slug')
            ->select('brand_slug', DB::raw('SUM(clicks) as total_clicks'))
            ->groupBy('brand_slug')
            ->pluck('total_clicks', 'brand_slug')
            ->map(fn ($value): int => (int) $value)
            ->all();
    }

    protected static function normalizePath(string $pagePath): string
    {
        $trimmed = trim($pagePath);
        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        $normalized = '/'.ltrim($trimmed, '/');

        return strlen($normalized) > 191
            ? substr($normalized, 0, 191)
            : $normalized;
    }

    protected static function normalizeSegment(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return strlen($trimmed) > $maxLength
            ? substr($trimmed, 0, $maxLength)
            : $trimmed;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    protected static function inferCatalogSlugs(string $pagePath): array
    {
        $parsedPath = trim((string) parse_url($pagePath, PHP_URL_PATH), '/');
        $segments = $parsedPath === '' ? [] : explode('/', $parsedPath);

        if (($segments[0] ?? null) === 'products' && isset($segments[1]) && $segments[1] !== '') {
            return [
                static::normalizeSegment($segments[1], 120),
                static::normalizeSegment($segments[2] ?? null, 120),
            ];
        }

        $queryString = (string) parse_url($pagePath, PHP_URL_QUERY);
        if ($queryString !== '') {
            parse_str($queryString, $query);
            $brandParam = $query['brand'] ?? null;

            if (is_array($brandParam)) {
                $brandParam = $brandParam[0] ?? null;
            }

            if (is_string($brandParam) && $brandParam !== '') {
                $firstBrand = explode(',', $brandParam)[0] ?? '';

                return [static::normalizeSegment($firstBrand, 120), null];
            }
        }

        return [null, null];
    }

    protected static function formatTargetLabel(string $pagePath, ?string $brandSlug, ?string $productSlug): string
    {
        if ($brandSlug !== null && $productSlug !== null) {
            return ucwords(str_replace('-', ' ', $brandSlug)).' — '.ucwords(str_replace('-', ' ', $productSlug));
        }

        if ($brandSlug !== null) {
            return ucwords(str_replace('-', ' ', $brandSlug)).' Catalog';
        }

        return $pagePath === '/' ? 'Home Page (/)' : $pagePath;
    }
}
