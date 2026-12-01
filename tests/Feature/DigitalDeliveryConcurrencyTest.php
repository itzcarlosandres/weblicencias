<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DigitalDeliveryConcurrencyTest extends TestCase
{
    public function test_simultaneous_orders_cannot_claim_the_same_unit(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'todokeys-concurrency-');
        $previous = config('database.connections.sqlite.database');
        try {
            config(['database.connections.sqlite.database' => $path, 'database.connections.sqlite.busy_timeout' => 5000]);
            DB::purge('sqlite');
            Artisan::call('migrate', ['--force' => true]);
            $buyer = User::factory()->create();
            $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
            $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
            app(LicenseService::class)->importLicenses($product, ['CONCURRENT-TEST-KEY']);
            $orders = [];
            foreach ([1, 2] as $unused) {
                $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 10, 'total' => 10]);
                $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 1]);
                $orders[] = $order;
            }
            $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path, 'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync'];
            $workers = array_map(fn ($order) => new Process([PHP_BINARY, base_path('tests/fixtures/digital-delivery-worker.php'), (string) $order->id], base_path(), $env, null, 30), $orders);
            foreach ($workers as $worker) $worker->start();
            foreach ($workers as $worker) $worker->wait();
            foreach ($workers as $worker) $this->assertTrue($worker->isSuccessful(), 'La entrega concurrente debe terminar de forma controlada: '.$worker->getErrorOutput());
            $this->assertSame(1, DB::table('order_item_licenses')->count());
            $this->assertSame(1, License::where('status', 'sold')->count());
            $this->assertSame(1, Order::where('status', 'delivered')->count());
            $this->assertSame(1, Order::where('status', 'processing')->count());
        } finally {
            DB::disconnect('sqlite');
            config(['database.connections.sqlite.database' => $previous]);
            DB::purge('sqlite');
            if (is_file($path)) unlink($path);
        }
    }
}
