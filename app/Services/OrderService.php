<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\License;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class OrderService
{
    protected CartService $cartService;
    protected PointsService $pointsService;

    public function __construct(CartService $cartService, PointsService $pointsService)
    {
        $this->cartService = $cartService;
        $this->pointsService = $pointsService;
    }

    public function createOrder(\App\Models\User $user, array $paymentData = []): Order
    {
        return DB::transaction(function () use ($user, $paymentData) {
            $cart = $this->cartService->getCart();
            $subtotal = $this->cartService->getSubtotal();
            $discount = $this->cartService->getDiscount();
            $tax = $this->cartService->getTax();
            $total = $this->cartService->getTotal();

            $ip = $paymentData['ip_address'] ?? request()->ip();
            $country = null;
            if ($ip && !in_array($ip, ['127.0.0.1', '::1', 'localhost'])) {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(3)->get("http://ip-api.com/json/{$ip}?fields=country");
                    if ($response->successful()) {
                        $country = $response->json('country');
                    }
                } catch (\Exception $e) {}
            }

            $order = Order::create([
                'user_id' => $user->id,
                'coupon_id' => Session::get('coupon_id'),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $paymentData['method'] ?? 'paypal',
                'payment_id' => $paymentData['id'] ?? null,
                'payment_status' => $paymentData['status'] ?? 'pending',
                'status' => 'pending',
                'ip_address' => $ip,
                'country' => $country,
                'user_agent' => $paymentData['user_agent'] ?? request()->userAgent(),
            ]);

            foreach ($cart as $item) {
                $product = Product::find($item['product_id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'product_image' => $product->image,
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                ]);
            }

            // Update coupon usage
            if ($couponId = Session::get('coupon_id')) {
                Coupon::where('id', $couponId)->increment('used_count');
            }

            return $order;
        });
    }

    public function deliverOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            // PHP 8.3 starts SQLite transactions as DEFERRED. Acquire the write lock
            // before reading inventory so a competing order waits instead of racing.
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('orders')->where('id', $order->id)->update(['updated_at' => DB::raw('updated_at')]);
            }
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $allDelivered = true;
            foreach ($lockedOrder->items()->lockForUpdate()->get() as $item) {
                $assigned = $item->deliveredLicenses()->count();
                // A pre-existing multi-unit line with only the old single link is ambiguous.
                if ($item->license_id && $assigned === 0) {
                    if ($item->quantity > 1) { $allDelivered = false; continue; }
                    $assigned = 1;
                }
                $needed = max(0, $item->quantity - $assigned);
                if ($needed === 0) continue;
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (! $product) { $allDelivered = false; continue; }
                $licenses = License::where('product_id', $item->product_id)->where('status', 'available')
                    ->orderBy('id')->lockForUpdate()->limit($needed)->get();
                if ($licenses->count() < $needed) { $allDelivered = false; continue; }
                foreach ($licenses as $license) {
                    $claimed = License::whereKey($license->id)->where('status', 'available')->update([
                        'order_id' => $lockedOrder->id, 'buyer_id' => $lockedOrder->user_id,
                        'status' => 'sold', 'sold_at' => now(),
                    ]);
                    if (! $claimed) throw new \RuntimeException('La disponibilidad cambió durante la entrega.');
                    $item->deliveredLicenses()->attach($license->id);
                }
                if (! $item->license_id) $item->update(['license_id' => $licenses->first()->id]);
                $product->update(['stock' => app(LicenseService::class)->getAvailableCount($product), 'sold_count' => $product->sold_count + $needed]);
            }
            $lockedOrder->update(['status' => $allDelivered ? 'delivered' : 'processing']);
        }, 3);
        $order->refresh();

        // Award points for the order only if they haven't been awarded yet
        if ($this->pointsService->isEnabled()) {
            $pointsAlreadyAwarded = \App\Models\PointTransaction::where('order_id', $order->id)
                ->where('type', 'earned')
                ->exists();

            if (!$pointsAlreadyAwarded) {
                $points = $this->pointsService->calculatePointsForOrder($order->total);
                if ($points > 0) {
                    $this->pointsService->awardPoints(
                        $order->user,
                        $points,
                        "Puntos por pedido #{$order->order_number}",
                        $order
                    );
                }

                // Award points to referrer on first purchase
                if ($order->user->referred_by) {
                    $isFirstOrder = Order::where('user_id', $order->user->id)
                        ->whereIn('status', ['paid', 'delivered', 'processing'])
                        ->count() <= 1;

                    if ($isFirstOrder) {
                        $referrer = $order->user->referrer;
                        if ($referrer) {
                            $rewardPoints = (int)\App\Models\Setting::get('referral_reward_points', '1000');
                            
                            if ($rewardPoints > 0) {
                                $this->pointsService->awardPoints(
                                    $referrer,
                                    $rewardPoints,
                                    "Bono por primera compra de tu referido {$order->user->name}"
                                );
                                
                                \Illuminate\Support\Facades\Mail::to($referrer->email)->queue(new \App\Mail\ReferralRewardMail($referrer, $order->user, $rewardPoints));
                            }
                        }
                    }
                }
            }
        }
    }

    public function getOrderWithDetails(int $orderId): Order
    {
        return Order::with(['items.product', 'items.license', 'user', 'coupon'])
            ->findOrFail($orderId);
    }
}
