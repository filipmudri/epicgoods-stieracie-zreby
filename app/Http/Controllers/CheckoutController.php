<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\Shop\CheckoutService;
use App\Services\Shop\CouponException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Simulácia nákupu – košík, objednávka a ďakovná stránka so žrebom.
 */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
    ) {}

    public function create(Request $request): View
    {
        $quantities = collect($this->checkout->products())
            ->map(fn (array $product, string $sku) => (int) old("qty.$sku", $product['default_qty']));

        // Kupón môže prísť z odkazu „Uplatniť v košíku“ (?kupon=...) alebo z neúspešného odoslania.
        $code = old('coupon', $request->query('kupon'));
        $coupon = null;
        $couponError = session('errors')?->first('coupon') ?: null;

        if (filled($code) && $couponError === null) {
            try {
                $coupon = $this->checkout->describeCoupon($this->checkout->findCoupon($code));
            } catch (CouponException $e) {
                $couponError = $e->getMessage();
            }
        }

        return view('shop.checkout', [
            'bootstrap' => [
                'products' => collect($this->checkout->products())
                    ->map(fn (array $p, string $sku) => [
                        'sku' => $sku,
                        'name' => $p['name'],
                        'variant' => $p['variant'],
                        'emoji' => $p['emoji'],
                        'price' => $p['price'],
                        'qty' => $quantities[$sku],
                    ])->values(),
                'maxQty' => config('shop.max_qty', 20),
                'threshold' => $this->checkout->scratchThreshold(),
                'coupon' => $coupon,
                'couponCode' => $code,
                'couponError' => $couponError,
                'routes' => [
                    'coupon' => route('checkout.coupon', ['code' => '__CODE__']),
                ],
            ],
        ]);
    }

    /** Overenie kupónu (AJAX) – vráti typ a hodnotu alebo chybu. */
    public function coupon(string $code): JsonResponse
    {
        try {
            $ticket = $this->checkout->findCoupon($code);
        } catch (CouponException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['coupon' => $this->checkout->describeCoupon($ticket)]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        try {
            $order = $this->checkout->placeOrder($request->quantities(), $request->validated('coupon'));
        } catch (CouponException $e) {
            return back()->withInput()->withErrors(['coupon' => $e->getMessage()]);
        }

        return redirect()->route('checkout.thanks', $order);
    }

    public function show(Order $order): View
    {
        $order->load('scratchTicket.order');

        return view('shop.thanks', [
            'order' => $order,
            'bootstrap' => [
                'order' => [
                    'number' => $order->number,
                    'total' => $order->total,
                ],
                'ticket' => $order->scratchTicket?->toCardArray(),
                'threshold' => $this->checkout->scratchThreshold(),
                'checkoutUrl' => route('checkout.create'),
            ],
        ]);
    }
}
