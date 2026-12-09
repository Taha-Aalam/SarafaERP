<?php

namespace App\Services;

use App\Models\MetalRate;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LiveMetalRateService
{
    /**
     * Supported major Indian jewellery hubs.
     */
    public const CITIES = [
        'guwahati' => 'Guwahati',
        'mumbai' => 'Mumbai',
        'delhi' => 'Delhi',
        'kolkata' => 'Kolkata',
        'chennai' => 'Chennai',
        'bangalore' => 'Bangalore',
        'hyderabad' => 'Hyderabad',
        'ahmedabad' => 'Ahmedabad',
        'jaipur' => 'Jaipur',
        'pune' => 'Pune',
        'india' => 'All India (National Average)',
    ];

    /** Absolute plausibility bounds for published anchor rates (₹/gram). */
    private const GOLD_24K_MIN = 1000.0;

    private const GOLD_24K_MAX = 60000.0;

    private const SILVER_999_MIN = 20.0;

    private const SILVER_999_MAX = 2000.0;

    /** Deviation allowed vs a trusted, fresh previous rate. */
    private const FRESH_DEVIATION_LIMIT = 0.10;

    /**
     * Deviation allowed when reviving from a stale/untrusted baseline
     * (e.g. seeded rates left by a long scheduler outage). A flat ±10%
     * here would permanently block the first real sync after any outage;
     * absolute plausibility bounds above remain the guard in this path.
     */
    private const REVIVAL_DEVIATION_LIMIT = 1.50;

    /**
     * Fetch live market rates and persist to database.
     *
     * City resolution: explicit argument → Setting `default_rate_city` →
     * national ('india') series. Publishing is guarded by
     * {@see validateAgainstLatest()} and wrapped in a transaction, so a
     * failed or implausible fetch never alters existing approved rates.
     *
     * @return array{city: string, source: string, gold_24k: float, gold_22k: float, silver_999: float, skipped: bool}
     */
    public static function sync(string $city = '', ?int $branchId = null, ?int $userId = null): array
    {
        $lock = Cache::lock('live-metal-rates-sync', 180);
        if (! $lock->acquire()) {
            Log::warning('LiveMetalRateService: sync skipped, another sync is already running.');

            return [
                'city' => self::resolveCityName($city),
                'source' => 'skipped',
                'gold_24k' => 0.0,
                'gold_22k' => 0.0,
                'silver_999' => 0.0,
                'skipped' => true,
            ];
        }

        try {
            $citySlug = self::resolveCitySlug($city);
            $cityName = self::CITIES[$citySlug];

            $rates = self::fetchIndianDomesticRates($citySlug)
                ?? self::fetchInternationalSpotFallback();

            self::validateAgainstLatest((float) $rates['gold_24k'], (float) $rates['silver_999']);

            $now = now();
            $source = $rates['source'];

            $rows = [
                ['Gold', '24K', $rates['gold_24k'], "Live Rate: {$cityName} ({$source})"],
                ['Gold', '22K', $rates['gold_22k'], "Live Rate: {$cityName} 916 Hallmark ({$source})"],
                ['Gold', '18K', $rates['gold_18k'], "Live Rate: {$cityName} 18K ({$source})"],
                ['Silver', '999', $rates['silver_999'], "Live Silver: {$cityName} ({$source})"],
            ];

            foreach (['20K', '14K', '9K'] as $purity) {
                $rows[] = ['Gold', $purity, JewelleryPriceCalculator::deriveRateFrom24K((float) $rates['gold_24k'], $purity), "Derived from {$cityName} 24K rate"];
            }

            DB::transaction(function () use ($rows, $now, $branchId, $userId): void {
                foreach ($rows as [$metalType, $purity, $rate, $notes]) {
                    MetalRate::create([
                        'branch_id' => $branchId,
                        'metal_type' => $metalType,
                        'purity' => $purity,
                        'rate_per_gram' => $rate,
                        'effective_at' => $now,
                        'status' => 'approved',
                        'created_by' => $userId,
                        'approved_by' => $userId,
                        'notes' => $notes,
                    ]);
                }
            });

            Log::info('LiveMetalRateService: live rates published.', [
                'city' => $cityName,
                'source' => $source,
                'gold_24k' => $rates['gold_24k'],
                'gold_22k' => $rates['gold_22k'],
                'silver_999' => $rates['silver_999'],
            ]);

            return [
                'city' => $cityName,
                'source' => $source,
                'gold_24k' => (float) $rates['gold_24k'],
                'gold_22k' => (float) $rates['gold_22k'],
                'silver_999' => (float) $rates['silver_999'],
                'skipped' => false,
            ];
        } catch (\Throwable $e) {
            Log::error('LiveMetalRateService: sync failed, existing approved rates unchanged.', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } finally {
            $lock->release();
        }
    }

    public static function resolveCitySlug(string $city = ''): string
    {
        $slug = strtolower(trim(
            $city !== '' ? $city : (Setting::get('default_rate_city') ?: 'india')
        ));

        return array_key_exists($slug, self::CITIES) ? $slug : 'india';
    }

    private static function resolveCityName(string $city = ''): string
    {
        return self::CITIES[self::resolveCitySlug($city)];
    }

    /**
     * Sanity guard: refuse to publish anchor rates that are empty, outside
     * absolute plausibility bounds, or deviating implausibly from the latest
     * approved rate. The strict ±10% limit applies when the previous rate is
     * a trusted live rate (has sync notes) and fresh (<48h old). When the
     * baseline is stale or a legacy seeded value, a wider revival band
     * applies so the sync can recover after an outage — still logged.
     *
     * @throws RuntimeException when the fetched rates must not be published.
     */
    public static function validateAgainstLatest(float $gold24k, float $silver999): void
    {
        if ($gold24k <= 0 || $silver999 <= 0) {
            throw new RuntimeException("Refusing to publish implausible rates (gold24k={$gold24k}, silver999={$silver999}).");
        }

        if ($gold24k < self::GOLD_24K_MIN || $gold24k > self::GOLD_24K_MAX
            || $silver999 < self::SILVER_999_MIN || $silver999 > self::SILVER_999_MAX) {
            throw new RuntimeException("Refusing to publish out-of-bounds rates (gold24k={$gold24k}, silver999={$silver999}).");
        }

        foreach ([['Gold', '24K', $gold24k], ['Silver', '999', $silver999]] as [$metal, $purity, $newRate]) {
            $previous = MetalRate::latestApprovedRow($metal, $purity);
            if (! $previous || (float) $previous->rate_per_gram <= 0) {
                continue;
            }

            $deviation = abs($newRate - (float) $previous->rate_per_gram) / (float) $previous->rate_per_gram;
            $trustedLiveRate = ! empty($previous->notes);
            $fresh = $previous->effective_at && $previous->effective_at->gt(now()->subHours(48));

            if ($trustedLiveRate && $fresh) {
                if ($deviation > self::FRESH_DEVIATION_LIMIT) {
                    throw new RuntimeException(sprintf(
                        'Refusing to publish %s %s rate %.2f: deviates %.1f%% from latest approved %.2f (limit ±%.0f%%).',
                        $metal, $purity, $newRate, $deviation * 100, (float) $previous->rate_per_gram, self::FRESH_DEVIATION_LIMIT * 100
                    ));
                }
            } elseif ($deviation > self::REVIVAL_DEVIATION_LIMIT) {
                throw new RuntimeException(sprintf(
                    'Refusing to publish %s %s rate %.2f: deviates %.1f%% from latest approved %.2f, beyond revival limit ±%.0f%%.',
                    $metal, $purity, $newRate, $deviation * 100, (float) $previous->rate_per_gram, self::REVIVAL_DEVIATION_LIMIT * 100
                ));
            } elseif ($deviation > self::FRESH_DEVIATION_LIMIT) {
                Log::warning('LiveMetalRateService: large rate move accepted from stale/legacy baseline.', [
                    'metal' => $metal,
                    'purity' => $purity,
                    'previous' => (float) $previous->rate_per_gram,
                    'new' => $newRate,
                    'deviation_pct' => round($deviation * 100, 2),
                    'previous_effective_at' => (string) $previous->effective_at,
                    'previous_notes' => $previous->notes,
                ]);
            }
        }
    }

    private static function fetchIndianDomesticRates(string $citySlug): ?array
    {
        // Groww occasionally serves a bot/challenge page without the data
        // payload; one retry absorbs most transient failures.
        return self::tryFetchIndianDomesticRates($citySlug)
            ?? self::tryFetchIndianDomesticRates($citySlug);
    }

    private static function tryFetchIndianDomesticRates(string $citySlug): ?array
    {
        try {
            // The national 'india' gold page redirects to a generic landing
            // page; any city page embeds the full physicalGoldRate map
            // (including 'india'), so fetch a stable city page for 'india'.
            $fetchSlug = $citySlug === 'india' ? 'mumbai' : $citySlug;
            $goldUrl = "https://groww.in/gold-rates/gold-rate-today-in-{$fetchSlug}";
            $opts = [
                'http' => [
                    'header' => "User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)\r\n",
                    'timeout' => 6,
                ],
            ];
            $html = @file_get_contents($goldUrl, false, stream_context_create($opts));

            if (! $html || ! preg_match('/<script[^>]*id=["\']__NEXT_DATA__["\'][^>]*>(.*?)<\/script>/s', $html, $matches)) {
                Log::warning('LiveMetalRateService: Groww gold page did not yield __NEXT_DATA__.', ['url' => $goldUrl]);

                return null;
            }

            $json = json_decode($matches[1], true);
            $phys = $json['props']['pageProps']['goldRateData']['physicalGoldRate'] ?? [];
            $cityData = $phys[$citySlug] ?? $phys['india'] ?? null;

            if (! $cityData || ! isset($cityData['price'])) {
                Log::warning('LiveMetalRateService: Groww gold data missing for city.', ['city' => $citySlug]);

                return null;
            }

            $gold24 = (float) ($cityData['price']['TWENTY_FOUR'] ?? 0);
            $gold22 = (float) ($cityData['price']['TWENTY_TWO'] ?? 0);
            $gold18 = (float) ($cityData['price']['EIGHTEEN'] ?? 0);
            $silverRate = self::fetchGrowwSilverRate($citySlug, $opts);

            if ($gold24 <= 0 || $gold22 <= 0 || $gold18 <= 0 || $silverRate === null) {
                Log::warning('LiveMetalRateService: Groww gold/silver fetch incomplete, falling back to spot.', [
                    'city' => $citySlug,
                    'gold24' => $gold24,
                    'silver' => $silverRate,
                ]);

                return null;
            }

            return [
                'source' => 'Indian Retail Market Feed',
                'gold_24k' => $gold24,
                'gold_22k' => $gold22,
                'gold_18k' => $gold18,
                'silver_999' => $silverRate,
            ];
        } catch (\Throwable $e) {
            Log::warning('LiveMetalRateService: Groww fetch failed.', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private static function fetchGrowwSilverRate(string $citySlug, array $opts): ?float
    {
        $silverUrl = "https://groww.in/silver-rates/silver-rate-today-in-{$citySlug}";
        $silverHtml = @file_get_contents($silverUrl, false, stream_context_create($opts));

        if (! $silverHtml || ! preg_match('/<script[^>]*id=["\']__NEXT_DATA__["\'][^>]*>(.*?)<\/script>/s', $silverHtml, $sm)) {
            return null;
        }

        $sJson = json_decode($sm[1], true);
        $pageProps = $sJson['props']['pageProps'] ?? [];

        foreach ($pageProps['cityRates'] ?? [] as $cr) {
            if (strtolower($cr['slug'] ?? '') === $citySlug || strtolower($cr['city'] ?? '') === $citySlug) {
                $price = (float) ($cr['todayPrice'] ?? 0);

                return $price > 0 ? $price : null;
            }
        }

        if ($citySlug === 'india') {
            // National series: silverItem spotPrice is ₹/kg, i.e. ₹/gram × 1000.
            $spot = (float) ($pageProps['silverItem']['spotPrice'] ?? 0);
            if ($spot > 0) {
                return round($spot / 1000, 2);
            }
            $first = $pageProps['cityRates'][0] ?? null;
            $price = (float) ($first['todayPrice'] ?? 0);

            return $price > 0 ? $price : null;
        }

        return null;
    }

    /**
     * Last-resort fallback: international spot × USD/INR converted to ₹/gram
     * with Indian import-duty factors. Fails visibly (throws) when any live
     * input is unavailable — never invents a rate.
     */
    private static function fetchInternationalSpotFallback(): array
    {
        $goldRes = Http::timeout(5)->get('https://api.gold-api.com/price/XAU');
        $silverRes = Http::timeout(5)->get('https://api.gold-api.com/price/XAG');
        $fxRes = Http::timeout(5)->get('https://open.er-api.com/v6/latest/USD');

        $goldUsdPerOz = $goldRes->successful() ? (float) ($goldRes->json()['price'] ?? 0) : 0.0;
        $silverUsdPerOz = $silverRes->successful() ? (float) ($silverRes->json()['price'] ?? 0) : 0.0;
        $inrRate = $fxRes->successful() ? (float) ($fxRes->json()['rates']['INR'] ?? 0) : 0.0;

        if ($goldUsdPerOz <= 0 || $silverUsdPerOz <= 0 || $inrRate <= 0) {
            throw new RuntimeException(sprintf(
                'Spot fallback unavailable (XAU=%s, XAG=%s, USD/INR=%s); refusing to invent rates.',
                $goldUsdPerOz ?: 'failed', $silverUsdPerOz ?: 'failed', $inrRate ?: 'failed'
            ));
        }

        // Indian import duty (BCD 15% + AIDC cess = ~16.8% landing factor)
        $dutyMultiplier = 1.168;

        $rawGoldPerGram = ($goldUsdPerOz * $inrRate) / 31.1034768;
        $gold24k = round($rawGoldPerGram * $dutyMultiplier, 2);
        $gold22k = JewelleryPriceCalculator::deriveRateFrom24K($gold24k, '22K');
        $gold18k = JewelleryPriceCalculator::deriveRateFrom24K($gold24k, '18K');

        $rawSilverPerGram = ($silverUsdPerOz * $inrRate) / 31.1034768;
        $silver999 = round($rawSilverPerGram * 1.32, 2);

        return [
            'source' => 'Spot + Indian Customs Import Duty (Landed)',
            'gold_24k' => $gold24k,
            'gold_22k' => $gold22k,
            'gold_18k' => $gold18k,
            'silver_999' => $silver999,
        ];
    }
}
