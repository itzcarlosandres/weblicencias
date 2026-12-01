<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Category;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use App\Filament\Resources\LicenseResource\Pages\ListLicenses;
use Filament\Actions\Testing\TestAction;
use App\Http\Controllers\Admin\AdminLicenseController;
use Illuminate\Http\Request;

class DigitalInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_retry_does_not_send_another_email_or_duplicate_cashback(): void
    {
        Mail::fake();
        \App\Models\Setting::set('cashback_percentage', '3', 'points');
        $buyer = User::factory()->create(['wallet_balance' => 0]);
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        app(LicenseService::class)->importLicenses($product, ['UNA']);
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 10, 'total' => 10, 'payment_method' => 'paypal']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 1]);
        $this->assertTrue(app(\App\Services\DeliveryService::class)->processOrder($order));
        $this->assertTrue(app(\App\Services\DeliveryService::class)->processOrder($order->fresh()));
        Mail::assertSent(\App\Mail\OrderDelivered::class, 1);
        $this->assertSame(1, \App\Models\WalletTransaction::where('reference_id', $order->id)->where('type', 'cashback')->count());
        $this->assertSame(1, License::where('buyer_id', $buyer->id)->count());
    }

    public function test_incomplete_delivery_does_not_send_delivered_email_or_cashback(): void
    {
        Mail::fake();
        $buyer = User::factory()->create(['wallet_balance' => 0]);
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        app(LicenseService::class)->importLicenses($product, ['UNA']);
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 20, 'total' => 20, 'payment_method' => 'paypal']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 2]);
        $this->assertFalse(app(\App\Services\DeliveryService::class)->processOrder($order));
        Mail::assertNotSent(\App\Mail\OrderDelivered::class);
        $this->assertEquals(0, $buyer->fresh()->wallet_balance);
        $this->assertSame('processing', $order->fresh()->status);
    }

    public function test_accounts_can_be_imported_from_the_inventory_page(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Cuenta', 'category_id' => $category->id, 'price' => 10, 'type' => 'subscription']);
        $this->actingAs($admin)->get('/admin/licenses')->assertOk();
        Livewire::test(ListLicenses::class)->callAction('import', ['product_id' => $product->id, 'delivery_type' => 'account', 'accounts' => 'usuario@example.test,"clave,con,comas"'])->assertHasNoActionErrors();
        $license = License::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('clave,con,comas', $license->account_credentials['password']);
    }

    public function test_two_account_units_are_delivered_to_buyer_without_password_in_email(): void
    {
        Mail::fake();
        $buyer = User::factory()->create();
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Cuentas', 'category_id' => $category->id, 'price' => 10]);
        app(LicenseService::class)->importAccounts($product, "uno@example.test,secreto-uno\ndos@example.test,secreto-dos");
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 20, 'total' => 20]);
        $item = $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 2]);
        app(OrderService::class)->deliverOrder($order);
        $this->assertSame(2, $item->deliveredLicenses()->where('delivery_type', 'account')->count());
        $this->assertSame(2, $buyer->licenses()->count());
        $this->actingAs($buyer)->get(route('customer.orders.show', $order))->assertOk()->assertDontSee('secreto-uno')->assertDontSee('uno@example.test');
        $html = (new \App\Mail\OrderDelivered($order->fresh()->load('user')))->render();
        $this->assertStringNotContainsString('secreto-uno', $html);
        $this->assertStringNotContainsString('secreto-dos', $html);
        $this->assertStringNotContainsString('uno@example.test', $html);
    }

    public function test_ambiguous_historical_line_is_not_delivered_again(): void
    {
        $buyer = User::factory()->create();
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        app(LicenseService::class)->importLicenses($product, ['YA-ENTREGADA', 'DISPONIBLE']);
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 20, 'total' => 20]);
        $license = License::where('key', 'YA-ENTREGADA')->firstOrFail();
        $license->markAsSold($order, $buyer);
        $item = $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 2, 'license_id' => $license->id]);
        app(OrderService::class)->deliverOrder($order);
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(0, $item->deliveredLicenses()->count());
        $this->assertSame('available', License::where('key', 'DISPONIBLE')->firstOrFail()->status);
    }

    public function test_accounts_require_registered_buyer_and_are_excluded_from_export_and_email(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $buyer = User::factory()->create();
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Cuenta', 'category_id' => $category->id, 'price' => 10, 'type' => 'subscription']);
        app(LicenseService::class)->importAccounts($product, 'usuario@example.test,secreto-falso');
        $license = License::where('product_id', $product->id)->firstOrFail();
        $this->actingAs($admin)->get('/admin/licenses')->assertOk()->assertDontSee('secreto-falso')->assertDontSee('usuario@example.test');
        Livewire::test(ListLicenses::class)->callAction(TestAction::make('assign')->table($license), ['email' => 'sin-registro@example.test'])->assertHasActionErrors();
        $this->assertSame('available', $license->fresh()->status);
        Mail::fake();
        Livewire::test(ListLicenses::class)->callAction(TestAction::make('assign')->table($license), ['email' => $buyer->email, 'send_email' => true])->assertHasNoActionErrors();
        $this->assertSame($buyer->id, $license->fresh()->buyer_id);
        $response = app(AdminLicenseController::class)->export(Request::create('/', 'GET'));
        ob_start();
        ($response->getCallback())();
        $csv = ob_get_clean();
        $this->assertStringNotContainsString('secreto-falso', $csv);
        $this->assertStringNotContainsString('usuario@example.test', $csv);
        $html = (new \App\Mail\LicenseManuallyAssignedMail($license->fresh()->load('product')))->render();
        $this->assertStringNotContainsString('secreto-falso', $html);
        $this->assertStringNotContainsString('usuario@example.test', $html);
    }

    public function test_import_accounts_encrypts_credentials_and_skips_duplicates(): void
    {
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Cuenta', 'category_id' => $category->id, 'price' => 10]);
        $result = app(LicenseService::class)->importAccounts($product, "usuario@example.test,secreto-falso\nusuario@example.test,secreto-falso");
        $this->assertSame(['imported' => 1, 'skipped' => 1], $result);
        $license = License::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('secreto-falso', $license->account_credentials['password']);
        $this->assertStringNotContainsString('secreto-falso', DB::table('licenses')->where('id', $license->id)->value('account_credentials'));
        $this->assertEquals(1, $product->fresh()->stock);
        try { app(LicenseService::class)->importAccounts($product, "otro,pass\ninvalida"); $this->fail('La fila inválida debe rechazarse.'); }
        catch (ValidationException $exception) { $this->assertCount(1, License::all()); }
    }

    public function test_account_import_modal_and_owner_only_reveal(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $buyer = User::factory()->create(); $other = User::factory()->create();
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Cuenta', 'category_id' => $category->id, 'price' => 10, 'type' => 'subscription']);
        $this->actingAs($admin)->get('/admin/products/'.$product->id.'/edit')->assertOk();
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])->callAction('importLicenses', [
            'delivery_type' => 'account', 'accounts' => 'usuario@example.test,secreto-falso',
        ])->assertHasNoActionErrors();
        $license = License::where('product_id', $product->id)->firstOrFail();
        $license->update(['status' => 'sold', 'buyer_id' => $buyer->id, 'sold_at' => now()]);
        $this->actingAs($buyer)->get('/mi-cuenta/licencias')->assertOk()->assertDontSee('secreto-falso')->assertDontSee('usuario@example.test');
        $this->actingAs($other)->post(route('customer.licenses.reveal', $license))->assertForbidden();
        $this->actingAs($buyer)->post(route('customer.licenses.reveal', $license))->assertOk()->assertJsonPath('credentials.password', 'secreto-falso')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_delivery_assigns_all_units_once_and_waits_for_stock(): void
    {
        Mail::fake();
        $buyer = User::factory()->create();
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        app(LicenseService::class)->importLicenses($product, ['UNO']);
        $order = Order::create(['user_id' => $buyer->id, 'status' => 'paid', 'subtotal' => 20, 'total' => 20]);
        $item = $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 2]);
        app(OrderService::class)->deliverOrder($order);
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(0, $item->deliveredLicenses()->count());
        app(LicenseService::class)->importLicenses($product, ['DOS']);
        app(OrderService::class)->deliverOrder($order);
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame(2, $item->deliveredLicenses()->count());
        app(OrderService::class)->deliverOrder($order);
        $this->assertSame(2, $item->deliveredLicenses()->count());
        $this->assertSame(2, License::where('buyer_id', $buyer->id)->count());
    }
}
