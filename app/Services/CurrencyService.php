<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CurrencyService
{
    /**
     * Initializes currency based on user IP.
     */
    public static function initCurrency()
    {
        if (!Session::has('currency')) {
            Session::put('currency', self::detectCurrency(request()->ip()));
        }
    }

    public static function currencyForCountry(?string $country): string
    {
        $country = strtoupper(trim($country ?? ''));
        if ($country === 'CO') return 'COP';
        if ($country === 'MX') return 'MXN';
        if (in_array($country, ['AT', 'BE', 'BG', 'HR', 'CY', 'EE', 'FI', 'FR', 'DE', 'GR', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PT', 'SK', 'SI', 'ES', 'AD', 'MC', 'SM', 'VA'], true)) return 'EUR';
        return $country === '' ? 'COP' : 'USD';
    }

    public static function detectCurrency(?string $ip): string
    {
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return 'COP';
        try {
            $request = Http::timeout(3);
            if ($caBundle = self::trustedCaBundle()) $request = $request->withOptions(['verify' => $caBundle]);
            $response = $request->get('https://ipapi.co/'.rawurlencode($ip).'/country/');
            $country = trim($response->body());
            return self::currencyForCountry($response->successful() && preg_match('/^[A-Za-z]{2}$/', $country) ? $country : null);
        } catch (\Throwable $e) {
            return 'COP';
        }
    }

    private static function trustedCaBundle(): ?string
    {
        if ($path = config('services.trm.ca_bundle')) return $path;
        if (PHP_OS_FAMILY === 'Windows') {
            foreach (['C:/Program Files/Git/ucrt64/etc/ssl/certs/ca-bundle.crt', 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt'] as $candidate) {
                if (is_file($candidate)) return $candidate;
            }
        }
        return null;
    }

    /**
     * Set explicit currency
     */
    public static function setCurrency($currency)
    {
        if (in_array($currency, ['USD', 'COP', 'MXN', 'EUR'])) {
            Session::put('currency', $currency);
        }
    }

    /**
     * Get current currency
     */
    public static function getCurrency()
    {
        return Session::get('currency', 'USD');
    }

    /**
     * Convert USD price to current session currency.
     */
    public static function convert($priceInUsd)
    {
        $currency = self::getCurrency();
        return $priceInUsd * self::getExchangeRateFor($currency);
    }

    /**
     * Format price to string based on currency
     */
    public static function format($priceInUsd)
    {
        $currency = self::getCurrency();
        $converted = self::convert($priceInUsd);

        if ($currency === 'COP') {
            return new \Illuminate\Support\HtmlString('<span class="text-[10px] sm:text-xs font-bold text-gray-400 dark:text-gray-500 mr-1 select-none">COP</span>' . number_format($converted, 2, ',', '.'));
        }

        if ($currency === 'MXN') {
            return new \Illuminate\Support\HtmlString('<span class="text-[10px] sm:text-xs font-bold text-gray-400 dark:text-gray-500 mr-1 select-none">MXN</span>' . number_format($converted, 2, '.', ','));
        }

        if ($currency === 'EUR') {
            return new \Illuminate\Support\HtmlString('<span class="text-sm font-bold text-gray-400 dark:text-gray-500 mr-1 select-none">€</span>' . number_format($converted, 2, ',', '.'));
        }

        return '$' . number_format($converted, 2, '.', ',');
    }

    /**
     * Backward compatibility wrapper
     */
    public static function getExchangeRate(): float
    {
        return self::getExchangeRateFor('COP');
    }

    /**
     * Gets live USD→ANY exchange rate.
     * Cached for 6 hours. Tries multiple free APIs; falls back to DB value or default.
     */
    public static function getExchangeRateFor(string $currency): float
    {
        $currency = strtoupper($currency);
        if ($currency === 'USD') {
            return 1.0;
        }

        if ($currency === 'COP') {
            if (Cache::get('cop_trm_unavailable')) throw new \RuntimeException('No hay una tasa COP disponible.');
            return Cache::remember('cop_exchange_rate', 21600, function () {
                try {
                    return self::refreshOfficialTrm();
                } catch (\Throwable $e) {
                    $stored = (float) \App\Models\Setting::get('trm_official_rate', \App\Models\Setting::get('exchange_rate_cop', 0));
                    if ($stored > 0) return $stored;
                    Cache::put('cop_trm_unavailable', true, 300);
                    throw new \RuntimeException('No hay una tasa COP disponible.', 0, $e);
                }
            });
        }

        $cacheKey = strtolower($currency) . '_exchange_rate';
        return Cache::remember($cacheKey, 21600, function () use ($currency) {
            // API 1: open.er-api.com — free tier, no key required
            try {
                $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(5)
                    ->get('https://open.er-api.com/v6/latest/USD');
                if ($response->successful()) {
                    $rate = (float) ($response->json("rates.{$currency}") ?? 0);
                    if ($rate > 0) {
                        self::persistRate($currency, $rate);
                        Log::info("CurrencyService: Tasa USD/{$currency} actualizada via open.er-api.com → {$rate}");
                        return $rate;
                    }
                }
            } catch (\Exception $e) {
                Log::warning("CurrencyService: open.er-api.com falló para {$currency}: " . $e->getMessage());
            }

            // API 2: fawazahmed0 — completamente gratis, sin key
            try {
                $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(5)
                    ->get('https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.min.json');
                if ($response->successful()) {
                    $rate = (float) ($response->json("usd." . strtolower($currency)) ?? 0);
                    if ($rate > 0) {
                        self::persistRate($currency, $rate);
                        Log::info("CurrencyService: Tasa USD/{$currency} actualizada via fawazahmed0 → {$rate}");
                        return $rate;
                    }
                }
            } catch (\Exception $e) {
                Log::warning("CurrencyService: fawazahmed0 API falló para {$currency}: " . $e->getMessage());
            }

            // Fallback: DB stored value or hardcoded default
            $defaultRates = [
                'COP' => 4200.0,
                'MXN' => 17.5,
                'EUR' => 0.92
            ];
            $dbRate = (float) \App\Models\Setting::get('exchange_rate_' . strtolower($currency), $defaultRates[$currency] ?? 1.0);
            Log::warning("CurrencyService: Todas las APIs fallaron para {$currency}. Usando valor DB: {$dbRate}");
            return $dbRate;
        });
    }

    /**
     * Persists rate to the DB (so admin panel stays in sync).
     */
    private static function persistRate(string $currency, float $rate): void
    {
        try {
            \App\Models\Setting::set('exchange_rate_' . strtolower($currency), round($rate, 4), 'general');
        } catch (\Exception $e) {
            Log::error("CurrencyService: Failed to persist rate for {$currency}: " . $e->getMessage());
        }
    }

    /**
     * Force-refreshes the cached rates.
     */
    public static function refreshRate(): float
    {
        Cache::forget('cop_exchange_rate');
        $rate = self::refreshOfficialTrm();
        Cache::forget('cop_trm_unavailable');
        Cache::put('cop_exchange_rate', $rate, 21600);
        return $rate;
    }

    /** TRM certificada por la Superintendencia Financiera, publicada en Datos Abiertos. */
    public static function refreshOfficialTrm(): float
    {
        try {
            $request = Http::acceptJson()->timeout(20);
            $caBundle = self::trustedCaBundle();
            if ($caBundle) $request = $request->withOptions(['verify' => $caBundle]);
            $response = $request->get('https://www.datos.gov.co/resource/32sa-8pi3.json', [
                '$order' => 'vigenciadesde DESC', '$limit' => 1,
            ])->throw();
            $row = $response->json('0');
            $today = now('America/Bogota')->toDateString();
            $start = substr((string) ($row['vigenciadesde'] ?? ''), 0, 10);
            $end = substr((string) ($row['vigenciahasta'] ?? ''), 0, 10);
            $rate = (float) ($row['valor'] ?? 0);
            if (($row['unidad'] ?? null) !== 'COP' || $rate <= 0 || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $start > $today || $end < $today) {
                throw new \RuntimeException('La fuente no devolvió una TRM vigente.');
            }
            \App\Models\Setting::set('exchange_rate_cop', (string) $rate, 'general');
            \App\Models\Setting::set('trm_official_rate', (string) $rate, 'general');
            \App\Models\Setting::set('trm_valid_from', $start, 'general');
            \App\Models\Setting::set('trm_valid_until', $end, 'general');
            \App\Models\Setting::set('trm_last_success', now()->toIso8601String(), 'general');
            \App\Models\Setting::set('trm_last_error', '', 'general');
            return $rate;
        } catch (\Throwable $e) {
            \App\Models\Setting::set('trm_last_error', 'No se pudo consultar una TRM oficial vigente.', 'general');
            throw new \RuntimeException('No se pudo consultar una TRM oficial vigente.', 0, $e);
        }
    }
}
