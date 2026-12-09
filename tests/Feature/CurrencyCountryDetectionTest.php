<?php

namespace Tests\Feature;

use App\Http\Middleware\DetectUserCurrency;
use App\Services\CurrencyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyCountryDetectionTest extends TestCase
{
    public function test_country_mapping_and_local_fallback(): void
    {
        $this->assertSame('COP', CurrencyService::currencyForCountry('CO'));
        $this->assertSame('MXN', CurrencyService::currencyForCountry('MX'));
        $this->assertSame('EUR', CurrencyService::currencyForCountry('ES'));
        $this->assertSame('EUR', CurrencyService::currencyForCountry('BG'));
        $this->assertSame('USD', CurrencyService::currencyForCountry('US'));
        $this->assertSame('COP', CurrencyService::detectCurrency('127.0.0.1'));
    }

    public function test_detection_happens_once_and_respects_existing_selection(): void
    {
        Http::fake(['ipapi.co/*' => Http::response('MX')]);
        session()->flush();
        $request = Request::create('/', 'GET', server: ['REMOTE_ADDR' => '8.8.8.8']);
        app(DetectUserCurrency::class)->handle($request, fn () => response('ok'));
        $this->assertSame('MXN', session('currency'));
        session(['currency' => 'EUR']);
        app(DetectUserCurrency::class)->handle($request, fn () => response('ok'));
        $this->assertSame('EUR', session('currency'));
        Http::assertSentCount(1);
    }

    public function test_failed_detection_defaults_to_cop(): void
    {
        Http::fake(['ipapi.co/*' => Http::response('', 503)]);
        Cache::put('cop_exchange_rate', 4000, 60);
        session()->flush();
        $request = Request::create('/', 'GET', server: ['REMOTE_ADDR' => '8.8.8.8']);
        app(DetectUserCurrency::class)->handle($request, fn () => response('ok'));
        $this->assertSame('COP', session('currency'));
    }
}
