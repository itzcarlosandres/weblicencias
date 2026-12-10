<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PayPalController;
use App\Http\Controllers\MercadoPagoController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WaitlistController;

// Public routes
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('robots');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/demos', [HomeController::class, 'demos'])->name('demos');
Route::get('/currency/{currency}', [HomeController::class, 'changeCurrency'])->name('currency.change');
Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
Route::get('/ofertas-flash', [ProductController::class, 'flashSales'])->name('products.flash-sales');
Route::get('/search/live', [ProductController::class, 'liveSearch'])->name('products.live-search');
Route::get('/producto/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/api/social-proof', [HomeController::class, 'socialProof'])->name('api.social-proof');
Route::get('/contacto', [HomeController::class, 'contact'])->name('contact');
Route::post('/contacto', [HomeController::class, 'contactSend'])->name('contact.send')->middleware('throttle:5,1');
Route::get('/centro-de-ayuda', [HomeController::class, 'helpCenter'])->name('help-center');
Route::get('/estado-del-sistema', [HomeController::class, 'systemStatus'])->name('system-status');

// Legal
Route::view('/terminos-y-condiciones', 'pages.legal.terms')->name('legal.terms');
Route::view('/politica-de-privacidad', 'pages.legal.privacy')->name('legal.privacy');
Route::view('/politica-de-reembolso', 'pages.legal.refunds')->name('legal.refunds');
Route::view('/cookie-policy', 'pages.legal.cookies')->name('legal.cookies');
// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Newsletter
// Route::post('/newsletter/subscribe', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');

// Cart
Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrito/agregar', [CartController::class, 'add'])->name('cart.add');
Route::post('/carrito/agregar-paquete', [CartController::class, 'addBundle'])->name('cart.addBundle');
Route::post('/carrito/actualizar', [CartController::class, 'update'])->name('cart.update');
Route::post('/carrito/eliminar', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/carrito/cupon', [CartController::class, 'applyCoupon'])->name('cart.coupon');
Route::delete('/carrito/cupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

// Checkout & Payments (Requires Auth)
Route::middleware('auth')->group(function () {
    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/procesar', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::post('/checkout/aplicar-puntos', [CheckoutController::class, 'applyPoints'])->name('checkout.apply-points');

    // PayPal
    Route::get('/paypal/crear-orden', [PayPalController::class, 'createOrder'])->name('checkout.paypal');
    Route::get('/paypal/capturar/{order}', [PayPalController::class, 'captureOrder'])->name('paypal.capture');
    Route::get('/paypal/cancelar', [PayPalController::class, 'cancel'])->name('paypal.cancel');

    // Mercado Pago
    Route::get('/mercadopago/pagar/{order}', [MercadoPagoController::class, 'pay'])->name('checkout.mercadopago');
    Route::get('/mercadopago/success', [MercadoPagoController::class, 'success'])->name('mercadopago.success');
    Route::get('/mercadopago/pending', [MercadoPagoController::class, 'pending'])->name('mercadopago.pending');
    Route::get('/mercadopago/failure', [MercadoPagoController::class, 'failure'])->name('mercadopago.failure');

    // Wompi
    Route::get('/wompi/pagar/{order}', [\App\Http\Controllers\WompiController::class, 'pay'])->name('checkout.wompi');
    Route::get('/wompi/callback', [\App\Http\Controllers\WompiController::class, 'callback'])->name('wompi.callback');
});

// Wompi & Mercado Pago Webhooks (outside auth middleware)
Route::get('/webhook/wompi', fn () => response()->json(['status' => 'ok', 'webhook' => 'wompi']))->name('wompi.webhook.status');
Route::post('/webhook/wompi', [\App\Http\Controllers\WompiController::class, 'webhook'])->name('wompi.webhook')->middleware('throttle:30,1');
Route::get('/webhook/mercadopago', fn () => response()->json(['status' => 'ok', 'webhook' => 'mercadopago']))->name('mercadopago.webhook.status');
Route::post('/webhook/mercadopago', [MercadoPagoController::class, 'webhook'])->name('mercadopago.webhook')->middleware('throttle:60,1');

// Socialite Routes
Route::get('/auth/google', [\App\Http\Controllers\SocialAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [\App\Http\Controllers\SocialAuthController::class, 'callback']);
Route::post('/auth/google/one-tap', [\App\Http\Controllers\SocialAuthController::class, 'oneTapCallback'])->name('google.one-tap');

// Blog
Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
// Auth routes
require __DIR__ . '/auth.php';

// Waitlist
Route::post('/waitlist', [WaitlistController::class, 'store'])->name('waitlist.store')->middleware('throttle:5,1');

// Customer routes
Route::prefix('mi-cuenta')->name('customer.')->middleware('auth')->group(function () {
    Route::post('/productos/{product}/reviews', [\App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/', [CustomerController::class, 'dashboard'])->name('dashboard');
    Route::get('/perfil', [CustomerController::class, 'profile'])->name('profile');
    Route::post('/perfil', [CustomerController::class, 'profileUpdate'])->name('profile.update');
    Route::get('/pedidos', [CustomerController::class, 'orders'])->name('orders');
    Route::get('/pedidos/{order}', [CustomerController::class, 'ordersShow'])->name('orders.show');
    Route::get('/pedidos/{order}/comprobante', [CustomerController::class, 'orderReceipt'])->name('orders.receipt');
    Route::get('/licencias', [CustomerController::class, 'licenses'])->name('licenses');
    Route::post('/licencias/{license}/reveal', [CustomerController::class, 'revealLicense'])->middleware('throttle:30,1')->name('licenses.reveal');
    Route::get('/tickets', [CustomerController::class, 'tickets'])->name('tickets');
    Route::post('/tickets', [CustomerController::class, 'ticketsStore'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [CustomerController::class, 'ticketsShow'])->name('tickets.show');
    Route::post('/tickets/{ticket}/responder', [CustomerController::class, 'ticketsReply'])->name('tickets.reply');
    Route::get('/mis-puntos', [CustomerController::class, 'points'])->name('points');
    Route::get('/mi-monedero', [CustomerController::class, 'wallet'])->name('wallet');
    Route::get('/favoritos', [CustomerController::class, 'wishlist'])->name('wishlist');
    Route::get('/referidos', [CustomerController::class, 'referrals'])->name('referrals');
});

// Admin routes
Route::get('/admin/email-preview/{type}', function (string $type) {
    $user = new \App\Models\User(['name' => 'Usuario de ejemplo', 'email' => 'ejemplo@example.com']);
    if ($type === 'welcome') return new \App\Mail\WelcomeEmail($user);
    if ($type === 'reset') return (new \App\Notifications\CustomResetPasswordNotification('token-de-ejemplo'))->toMail($user)->render();
    if ($type === 'license') {
        $product = new \App\Models\Product(['name' => 'Producto de ejemplo']);
        $license = new \App\Models\License(['key' => 'EJEMPLO-SIN-VALOR', 'status' => 'available']);
        $license->setRelation('product', $product);
        return new \App\Mail\LicenseManuallyAssignedMail($license);
    }
    abort(404);
})->middleware(['auth', 'role:admin'])->name('admin.email-preview');

// Keep saved links to the previous address working without exposing another panel.
Route::get('/admin-nuevo/{path?}', function (?string $path = null) {
    $target = '/admin'.($path === null ? '' : '/'.$path);
    $query = request()->getQueryString();
    return redirect()->to($target.($query ? '?'.$query : ''), 302);
})->where('path', '.*');

