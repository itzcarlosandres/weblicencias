<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\CurrencyService;
use Illuminate\Support\Facades\Log;

class DetectUserCurrency
{
    protected CurrencyService $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check for manual override first
        if ($request->has('currency')) {
            $currency = strtoupper($request->get('currency'));
            if (in_array($currency, ['USD', 'COP', 'MXN', 'EUR'])) {
                session(['currency' => $currency]);
                
                // Remove currency parameter from URL
                $url = $request->url();
                $query = $request->except('currency');
                if (!empty($query)) {
                    $url .= '?' . http_build_query($query);
                }
                
                return redirect($url);
            }
        }

        // Check if currency is already set in session
        if (!session()->has('currency')) {
            session(['currency' => $request->isMethod('GET') && ! $request->is('currency/*') ? CurrencyService::detectCurrency($request->ip()) : 'COP']);
        }

        if (session('currency') === 'COP') {
            try {
                CurrencyService::getExchangeRateFor('COP');
            } catch (\Throwable $e) {
                session(['currency' => 'USD']);
            }
        }

        return $next($request);
    }
}
