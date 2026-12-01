<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    public function index()
    {
        $cart = $this->cartService->getCart();
        $subtotal = $this->cartService->getSubtotal();
        $discount = $this->cartService->getDiscount();
        $tax = $this->cartService->getTax();
        $total = $this->cartService->getTotal();
        $couponCode = $this->cartService->getCouponCode();
        $offers = Product::active()->inStock()
            ->whereNotIn('id', array_keys($cart))
            ->where(function ($query) {
                $query->where('is_top_deal', true)
                    ->orWhere('discount', '>', 0)
                    ->orWhereColumn('compare_price', '>', 'price');
            })
            ->orderByDesc('is_top_deal')->orderByDesc('is_featured')->latest()->limit(4)->get();

        return view('pages.cart', compact('cart', 'subtotal', 'discount', 'tax', 'total', 'couponCode', 'offers'));
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);
        $product = Product::findOrFail($validated['product_id']);
        $quantity = (int) ($validated['quantity'] ?? 1);
        $existingQuantity = (int) ($this->cartService->getCart()[$product->id]['quantity'] ?? 0);

        if ($existingQuantity + $quantity > $product->stock) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'quantity' => 'La cantidad solicitada supera el stock disponible, incluyendo las unidades que ya están en tu carrito.',
            ]);
        }

        $this->cartService->addItem($product, $quantity);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'count' => $this->cartService->getCount(),
                'message' => 'Producto agregado al carrito'
            ]);
        }

        return back()->with('success', 'Producto agregado al carrito');
    }

    public function addBundle(Request $request)
    {
        $validated = $request->validate([
            'product_id_1' => ['required', 'integer', 'different:product_id_2'],
            'product_id_2' => ['required', 'integer'],
        ]);
        $product1 = Product::where('is_active', true)->findOrFail($validated['product_id_1']);
        $product2 = Product::where('is_active', true)->findOrFail($validated['product_id_2']);
        $cart = $this->cartService->getCart();
        foreach ([$product1, $product2] as $item) {
            if ($item->stock < 1) {
                $message = 'Uno de los productos ya no tiene stock disponible.';
                return $request->ajax() ? response()->json(['success' => false, 'message' => $message], 422) : back()->withErrors(['product' => $message]);
            }
            if (isset($cart[$item->id])) {
                $message = 'Para aplicar el descuento del paquete, primero retira estos productos del carrito.';
                return $request->ajax() ? response()->json(['success' => false, 'message' => $message], 422) : back()->withErrors(['product' => $message]);
            }
        }

        // Calculate 15% discount for both
        $this->cartService->addDiscountedItem($product1, 1, 15);
        $this->cartService->addDiscountedItem($product2, 1, 15);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'count' => $this->cartService->getCount(),
                'message' => 'Paquete agregado al carrito con 15% de descuento'
            ]);
        }

        return back()->with('success', 'Paquete agregado al carrito');
    }

    public function update(Request $request)
    {
        $this->cartService->updateQuantity($request->product_id, $request->quantity);

        return response()->json([
            'success' => true,
            'count' => $this->cartService->getCount(),
            'subtotal' => $this->cartService->getSubtotal(),
            'total' => $this->cartService->getTotal(),
        ]);
    }

    public function remove(Request $request)
    {
        $this->cartService->removeItem($request->product_id);

        return response()->json([
            'success' => true,
            'count' => $this->cartService->getCount(),
            'subtotal' => $this->cartService->getSubtotal(),
            'total' => $this->cartService->getTotal(),
        ]);
    }

    public function applyCoupon(Request $request)
    {
        $result = $this->cartService->applyCoupon($request->code);

        return response()->json($result);
    }

    public function removeCoupon()
    {
        $this->cartService->removeCoupon();

        return response()->json([
            'success' => true,
            'discount' => 0,
            'total' => $this->cartService->getTotal(),
        ]);
    }
}
