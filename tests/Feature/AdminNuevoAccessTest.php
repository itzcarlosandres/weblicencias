<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\BadgeResource\Pages\CreateBadge;
use App\Filament\Resources\BadgeResource\Pages\EditBadge;
use App\Models\Badge;
use App\Models\Brand;
use App\Filament\Resources\BrandResource\Pages\CreateBrand;
use App\Filament\Resources\BrandResource\Pages\EditBrand;
use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Models\Coupon;
use App\Filament\Resources\ProductAttributeResource\Pages\ManageProductAttributes;
use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Product;
use App\Models\Review;
use Filament\Actions\Testing\TestAction;
use App\Filament\Resources\TicketResource\Pages\ViewTicket;
use App\Models\Ticket;
use App\Models\Order;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Services\DeliveryService;
use App\Mail\PendingOrderReminder;
use Illuminate\Support\Facades\Mail;
use App\Filament\Resources\UserResource\Pages\ViewUser;
use App\Filament\Resources\LicenseResource\Pages\ListLicenses;
use App\Models\License;
use App\Mail\LicenseManuallyAssignedMail;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Mail\WishlistPriceDropMail;
use App\Models\Wishlist;
use App\Models\BlogPost;
use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Filament\Pages\Marketing;
use App\Mail\MarketingEmail;
use App\Filament\Pages\StoreSettings;
use App\Models\Setting;
use App\Mail\WelcomeEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNuevoAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_quick_menu_and_pending_activity_use_real_counts(): void
    {
        $this->get('/admin/pending-activity')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/pending-activity')->assertForbidden();
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        Order::create(['user_id' => $admin->id, 'status' => 'pending', 'subtotal' => 10, 'total' => 10]);
        Ticket::create(['user_id' => $admin->id, 'subject' => 'Prueba', 'status' => 'open', 'priority' => 'medium']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Ver tienda')->assertSee('Crear producto')->assertSee('Notificaciones y pendientes');
        $this->get('/admin/pending-activity')->assertOk()->assertSee('1 pedido pendiente de pago')->assertSee('1 ticket abierto')->assertSee('No es un historial de notificaciones');
    }

    public function test_platform_icons_are_displayed_and_can_be_selected(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        \App\Models\ProductAttribute::create(['type' => 'platform', 'value' => 'Windows']);
        \App\Models\ProductAttribute::create(['type' => 'platform', 'value' => 'Steam', 'icon' => 'fa-brands fa-xbox']);
        $this->actingAs($admin)->get('/admin/product-attributes')->assertOk()
            ->assertSee('fa-brands fa-windows', false)->assertSee('fa-brands fa-xbox', false);
        Livewire::test(ManageProductAttributes::class)
            ->callAction('create', ['type' => 'platform', 'value' => 'PlayStation', 'icon' => 'fa-brands fa-playstation'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('product_attributes', ['type' => 'platform', 'value' => 'PlayStation', 'icon' => 'fa-brands fa-playstation']);
    }

    public function test_admin_can_edit_an_attribute_without_changing_existing_products(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10, 'platform' => 'PC']);
        $attribute = \App\Models\ProductAttribute::create(['type' => 'platform', 'value' => 'PC']);
        $this->actingAs($admin)->get('/admin/product-attributes')->assertOk();
        Livewire::test(ManageProductAttributes::class)
            ->callAction(TestAction::make('edit')->table($attribute), ['value' => 'Ordenador', 'icon' => 'computer'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('product_attributes', ['id' => $attribute->id, 'type' => 'platform', 'value' => 'Ordenador', 'icon' => 'computer']);
        $this->assertSame('PC', $product->fresh()->platform);
    }

    public function test_product_license_details_and_stock_are_saved_and_can_be_edited(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Software', 'is_active' => true, 'order' => 0]);
        foreach (['platform' => 'PC', 'region' => 'Global', 'activation_method' => 'Clave'] as $type => $value) {
            \App\Models\ProductAttribute::create(compact('type', 'value'));
        }
        $this->actingAs($admin)->get('/admin/products/create')->assertOk()
            ->assertSee('Plataforma')->assertSee('Región')->assertSee('Stock');
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Licencia completa', 'category_id' => $category->id, 'type' => 'license', 'price' => 20,
            'stock' => 7, 'platform' => 'PC', 'region' => 'Global', 'activation_method' => 'Clave',
            'delivery_time' => '24 horas', 'warranty_days' => 45,
        ])->call('create')->assertHasNoFormErrors();
        $product = Product::where('name', 'Licencia completa')->firstOrFail();
        $this->assertDatabaseHas('products', [
            'id' => $product->id, 'stock' => 7, 'platform' => 'PC', 'region' => 'Global',
            'activation_method' => 'Clave', 'delivery_time' => '24 horas', 'warranty_days' => 45,
        ]);
        \App\Models\ProductAttribute::where('type', 'platform')->delete();
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['stock' => 4])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 4, 'platform' => 'PC', 'region' => 'Global']);
    }

    public function test_previous_panel_urls_redirect_to_the_new_panel(): void
    {
        $this->get('/admin-nuevo/login')->assertRedirect('/admin/login');
        $this->get('/admin-nuevo/products?search=test')->assertRedirect('/admin/products?search=test');
        $this->get('/admin/configuracion')->assertNotFound();
    }

    public function test_visual_help_editors_preserve_the_store_json_format(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        Setting::set('faq_content', json_encode([['question' => 'Antes', 'answer' => 'Respuesta']], JSON_UNESCAPED_UNICODE), 'general');
        $this->actingAs($admin)->get('/admin/store-settings')->assertOk();
        Livewire::test(StoreSettings::class)->fillForm([
            'faq_content' => [['question' => 'Nueva pregunta', 'answer' => 'Nueva respuesta']],
            'help_center_content' => [['category' => 'delivery', 'question' => 'Entrega', 'answer' => '<p>Respuesta</p>']],
        ])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Nueva pregunta', json_decode(Setting::get('faq_content'), true)[0]['question']);
        $this->assertSame('delivery', json_decode(Setting::get('help_center_content'), true)[0]['category']);
    }

    public function test_all_new_panel_sections_require_admin_and_open_for_admin(): void
    {
        $paths = ['products', 'categories', 'brands', 'product-attributes', 'badges', 'licenses', 'orders', 'users', 'referrals', 'reviews', 'tickets', 'coupons', 'blog-posts', 'marketing', 'store-settings'];
        foreach ($paths as $path) $this->get('/admin/'.$path)->assertRedirect('/admin/login');
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach ($paths as $path) $this->get('/admin/'.$path)->assertForbidden();
        Role::create(['name' => 'admin']);
        $user->assignRole('admin');
        foreach ($paths as $path) $this->get('/admin/'.$path)->assertOk();
    }

    public function test_product_ai_generation_uses_simulated_service(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $this->actingAs($admin);
        $this->get('/admin/products/create')->assertOk();
        Setting::set('gemini_api_key', 'fake-key', 'ai');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['description' => '<p>Generado</p>', 'meta_title' => 'Título IA', 'meta_description' => 'Descripción IA'])]]]]]])]);
        Livewire::test(CreateProduct::class)->fillForm(['name' => 'Producto de prueba'])
            ->callAction(TestAction::make('generateAi')->schemaComponent('name'))
            ->assertHasNoActionErrors()->assertFormSet(['description' => '<p>Generado</p>', 'meta_title' => 'Título IA']);
        Http::assertSentCount(1);
    }

    public function test_settings_keep_secrets_when_blank_and_can_send_a_fake_test_email(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        Setting::set('mail_password', 'existing-secret', 'emails');
        Setting::set('site_name', 'Original', 'general');
        $this->actingAs($admin)->get('/admin/store-settings')->assertOk()->assertDontSee('existing-secret');
        Livewire::test(StoreSettings::class)->fillForm(['site_name' => 'Nueva tienda', 'mail_password' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertSame('existing-secret', Setting::get('mail_password'));
        $this->assertSame('Nueva tienda', Setting::get('site_name'));
        Mail::fake();
        Livewire::test(StoreSettings::class)->callAction('testMail', ['email' => $admin->email, 'type' => 'welcome'])->assertHasNoActionErrors();
        Mail::assertSent(WelcomeEmail::class);
    }

    public function test_marketing_can_target_selected_users_without_real_mail(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $recipient = User::factory()->create();
        $this->actingAs($admin)->get('/admin/marketing')->assertOk();
        Mail::fake();
        Livewire::test(Marketing::class)->callAction('send', [
            'recipients' => 'selected', 'user_ids' => [$recipient->id], 'subject' => 'Prueba', 'title' => 'Hola', 'content' => 'Mensaje',
        ])->assertHasNoActionErrors();
        Mail::assertSent(MarketingEmail::class, 1);
        Mail::assertSent(MarketingEmail::class, fn ($mail) => $mail->hasTo($recipient->email));
    }

    public function test_blog_articles_can_be_created_and_published(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/blog-posts')->assertOk();
        Livewire::test(CreateBlogPost::class)->fillForm(['title' => 'Artículo de prueba', 'content' => '<p>Contenido</p>', 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $post = BlogPost::where('title', 'Artículo de prueba')->firstOrFail();
        $this->assertNotNull($post->published_at);
        $this->assertSame($admin->id, $post->author_id);
        Livewire::test(EditBlogPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => 'Artículo actualizado'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('articulo-actualizado', $post->fresh()->slug);
    }

    public function test_products_can_be_created_edited_and_imported_in_the_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Producto nuevo', 'category_id' => $category->id, 'type' => 'license', 'price' => 20, 'stock' => 0,
        ])->call('create')->assertHasNoFormErrors();
        $product = Product::where('name', 'Producto nuevo')->firstOrFail();
        Wishlist::create(['product_id' => $product->id, 'user_id' => $admin->id]);
        Mail::fake();
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['price' => 10, 'is_bestseller' => true])->call('save')->assertHasNoFormErrors();
        $this->assertEquals(10, $product->fresh()->price);
        $this->assertTrue($product->fresh()->is_bestseller);
        Mail::assertQueued(WishlistPriceDropMail::class);
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction('importLicenses', ['licenses' => "DEMO-ONE\nDEMO-TWO"])->assertHasNoActionErrors();
        $this->assertEquals(2, $product->fresh()->stock);
    }

    public function test_product_creation_still_validates_fields_in_both_columns(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => '', 'category_id' => null, 'price' => -1,
        ])->call('create')->assertHasFormErrors(['name', 'category_id', 'price']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_guest_is_redirected_to_panel_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_non_admin_is_forbidden_even_in_local_environment(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/store-settings')->assertForbidden();
        $this->get('/admin/email-preview/welcome')->assertForbidden();
    }

    public function test_admin_can_access_dashboard_and_legacy_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Productos activos');
        $this->get('/admin/email-preview/welcome')->assertOk();
        $this->get('/admin/email-preview/license')->assertOk()->assertSee('EJEMPLO-SIN-VALOR');
        $this->get('/admin/email-preview/reset')->assertOk();
    }

    public function test_admin_can_manage_categories_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->get('/admin/categories/create')->assertOk();

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Categoría de prueba', 'is_active' => true, 'order' => 2])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Categoría de prueba', 'slug' => 'categoria-de-prueba']);
        $category = Category::where('name', 'Categoría de prueba')->firstOrFail();
        $this->get('/admin/categories/'.$category->id.'/edit')->assertOk();
        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'Categoría actualizada', 'is_active' => false, 'order' => 3])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Categoría actualizada', 'is_active' => false]);
    }

    public function test_admin_can_manage_badges_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/badges')->assertOk();
        Livewire::test(CreateBadge::class)
            ->fillForm(['name' => 'Oferta', 'color' => 'orange', 'icon' => 'fa-solid fa-star', 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $badge = Badge::where('name', 'Oferta')->firstOrFail();
        Livewire::test(EditBadge::class, ['record' => $badge->getRouteKey()])
            ->fillForm(['name' => 'Nuevo', 'color' => 'blue', 'is_active' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('badges', ['id' => $badge->id, 'name' => 'Nuevo', 'color' => 'blue', 'is_active' => false]);
    }

    public function test_admin_can_manage_brands_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/brands')->assertOk();
        Livewire::test(CreateBrand::class)
            ->fillForm(['name' => 'Marca prueba', 'is_active' => true, 'show_on_home' => true])
            ->call('create')->assertHasNoFormErrors();
        $brand = Brand::where('slug', 'marca-prueba')->firstOrFail();
        Livewire::test(EditBrand::class, ['record' => $brand->getRouteKey()])
            ->fillForm(['name' => 'Marca nueva', 'is_active' => false, 'show_on_home' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'slug' => 'marca-nueva', 'show_on_home' => false]);
    }

    public function test_admin_can_manage_coupons_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/coupons')->assertOk();
        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'prueba', 'type' => 'percentage', 'value' => 10, 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $coupon = Coupon::where('code', 'PRUEBA')->firstOrFail();
        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])
            ->fillForm(['value' => 15, 'is_active' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('coupons', ['id' => $coupon->id, 'value' => 15, 'is_active' => false]);
    }

    public function test_admin_can_create_attributes_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get('/admin/product-attributes')->assertOk();
        Livewire::test(ManageProductAttributes::class)
            ->callAction('create', ['type' => 'platform', 'value' => 'PC de prueba'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('product_attributes', ['type' => 'platform', 'value' => 'PC de prueba']);
    }

    public function test_blacklist_is_not_exposed_in_admin_and_existing_records_are_preserved(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        \App\Models\Blacklist::create(['type' => 'ip', 'value' => '192.0.2.1', 'reason' => 'Prueba']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Lista negra');
        $this->get('/admin/blacklists')->assertNotFound();
        $this->assertDatabaseHas('blacklists', ['type' => 'ip', 'value' => '192.0.2.1']);
    }

    public function test_admin_can_moderate_reviews_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        $review = Review::create(['user_id' => $admin->id, 'product_id' => $product->id, 'rating' => 5, 'is_approved' => false]);
        $this->actingAs($admin)->get('/admin/reviews')->assertOk();
        Livewire::test(ListReviews::class)->callAction(TestAction::make('approve')->table($review))->assertHasNoActionErrors();
        $this->assertTrue($review->fresh()->is_approved);
        Livewire::test(ListReviews::class)->callAction(TestAction::make('unapprove')->table($review))->assertHasNoActionErrors();
        $this->assertFalse($review->fresh()->is_approved);
    }

    public function test_admin_can_view_referrals_in_new_panel(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create(['name' => 'Referente']);
        $admin->assignRole('admin');
        User::factory()->create(['referred_by' => $admin->id]);
        $this->actingAs($admin)->get('/admin/referrals')->assertOk()->assertSee('Referente');
    }

    public function test_admin_can_reply_and_change_ticket_status(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $ticket = Ticket::create(['user_id' => $admin->id, 'subject' => 'Consulta', 'status' => 'open', 'priority' => 'medium']);
        $this->actingAs($admin)->get('/admin/tickets')->assertOk();
        $this->get('/admin/tickets/'.$ticket->id)->assertOk();
        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('reply', ['message' => 'Respuesta de prueba'])->assertHasNoActionErrors();
        $this->assertDatabaseHas('ticket_messages', ['ticket_id' => $ticket->id, 'message' => 'Respuesta de prueba']);
        $this->assertSame('answered', $ticket->fresh()->status);
        Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
            ->callAction('changeStatus', ['status' => 'closed'])->assertHasNoActionErrors();
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_admin_can_manage_order_without_external_side_effects(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Producto', 'category_id' => $category->id, 'price' => 10]);
        $order = Order::create(['user_id' => $admin->id, 'status' => 'pending', 'subtotal' => 20, 'total' => 20]);
        $item = $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'product_slug' => $product->slug, 'price' => 10, 'quantity' => 2]);
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->get('/admin/orders/'.$order->id)->assertOk();
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => 'processing'])->assertHasNoActionErrors();
        $this->assertSame('processing', $order->fresh()->status);
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('removeItem', ['item' => $item->id])->assertHasNoActionErrors();
        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
        $this->assertEquals(0, $order->fresh()->total);
    }

    public function test_order_delivery_and_reminder_use_existing_workflows(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $order = Order::create(['user_id' => $admin->id, 'status' => 'pending', 'subtotal' => 20, 'total' => 20]);
        $this->actingAs($admin);
        $this->get('/admin/orders/'.$order->id)->assertOk();
        Mail::fake();
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('reminder')->assertHasNoActionErrors();
        Mail::assertSent(PendingOrderReminder::class);
        $this->mock(DeliveryService::class, fn ($mock) => $mock->shouldReceive('processOrder')->once());
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('changeStatus', ['status' => 'paid'])->assertHasNoActionErrors();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_admin_can_adjust_user_balances_with_existing_rules(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $user = User::factory()->create(['points' => 5, 'wallet_balance' => 10]);
        $this->actingAs($admin)->get('/admin/users/'.$user->id)->assertOk();
        Livewire::test(ViewUser::class, ['record' => $user->getRouteKey()])
            ->callAction('adjustPoints', ['amount' => 10, 'description' => 'Prueba'])->assertHasNoActionErrors();
        $this->assertEquals(15, $user->fresh()->points);
        Livewire::test(ViewUser::class, ['record' => $user->getRouteKey()])
            ->callAction('adjustWallet', ['amount' => -3, 'description' => 'Prueba'])->assertHasNoActionErrors();
        $this->assertEquals(7, $user->fresh()->wallet_balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $user->id, 'description' => 'Prueba']);
        Livewire::test(ViewUser::class, ['record' => $user->getRouteKey()])
            ->callAction('adjustWallet', ['amount' => -100, 'description' => 'Sin saldo'])->assertHasActionErrors();
        $this->assertEquals(7, $user->fresh()->wallet_balance);
    }

    public function test_admin_can_import_and_assign_licenses_without_real_email(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create(['name' => 'Prueba', 'is_active' => true, 'order' => 0]);
        $product = Product::create(['name' => 'Licencia prueba', 'category_id' => $category->id, 'price' => 10, 'type' => 'license']);
        $this->actingAs($admin)->get('/admin/licenses')->assertOk();
        Livewire::test(ListLicenses::class)
            ->callAction('import', ['product_id' => $product->id, 'licenses' => "TEST-ONE\nTEST-TWO\nTEST-ONE"])->assertHasNoActionErrors();
        $this->assertEquals(2, $product->fresh()->stock);
        $license = License::where('product_id', $product->id)->where('key', 'TEST-ONE')->firstOrFail();
        Livewire::test(ListLicenses::class)->callAction('export', ['product_id' => $product->id])->assertFileDownloaded();
        Mail::fake();
        Livewire::test(ListLicenses::class)->callAction(TestAction::make('assign')->table($license), ['email' => $admin->email, 'send_email' => true])->assertHasNoActionErrors();
        $this->assertSame('sold', $license->fresh()->status);
        $this->assertEquals(1, $product->fresh()->stock);
        Mail::assertQueued(LicenseManuallyAssignedMail::class);
        Livewire::test(ListLicenses::class)->assertActionHidden(TestAction::make('delete')->table($license->fresh()));
        $available = License::where('product_id', $product->id)->where('key', 'TEST-TWO')->firstOrFail();
        Livewire::test(ListLicenses::class)->callAction(TestAction::make('delete')->table($available))->assertHasNoActionErrors();
        $this->assertEquals(0, $product->fresh()->stock);
    }
}
