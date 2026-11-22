<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingService;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja masih kosong.');
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        $items = collect();
        $subtotal = 0;

        foreach ($cart as $productId => $itemData) {
            $product = $products->get($productId);
            if (!$product) {
                continue;
            }

            $quantity = is_array($itemData)
                ? (int) ($itemData['quantity'] ?? $itemData['qty'] ?? 1)
                : (int) $itemData;

            if ($quantity <= 0) {
                continue;
            }

            $lineTotal = (float) $product->price * $quantity;
            $subtotal += $lineTotal;

            $items->push(compact('product', 'quantity', 'lineTotal'));
        }

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Produk di keranjang tidak tersedia.');
        }

        $checkoutToken = (string) Str::uuid();
        $request->session()->put('checkout_token', $checkoutToken);

        $shippingServices = $this->resolveShippingServices();

        return view('checkout.index', compact('items', 'subtotal', 'shippingServices', 'checkoutToken'));
    }

    public function store(CheckoutRequest $request)
    {
        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja masih kosong.');
        }

        $sessionToken = $request->session()->get('checkout_token');
        $submittedToken = $request->input('checkout_token');

        if ($sessionToken && $submittedToken && !hash_equals((string) $sessionToken, (string) $submittedToken)) {
            return redirect()
                ->route('checkout.index')
                ->with('error', 'Token checkout tidak valid atau sudah digunakan. Silakan coba lagi.');
        }

        $validated = $request->validated();

        $shippingServices = $this->resolveShippingServices();
        $selectedId = (int) ($validated['shipping_service_id'] ?? $request->input('shipping_service_id') ?? 0);
        $selectedService = $shippingServices->firstWhere('id', $selectedId) ?? $shippingServices->first();

        $shippingCourier = $selectedService->courier ?? 'JNE';
        $shippingServiceName = $selectedService->service ?? 'REG';
        $shippingEta = $selectedService->eta ?? '2-3 hari';
        $shippingCost = $selectedService ? (float) ($selectedService->cost ?? 0) : 0.0;

        $recipientPhone = $validated['phone']
            ?? $validated['recipient_phone']
            ?? $request->input('phone')
            ?? '-';

        $shippingAddress = $validated['address']
            ?? $validated['shipping_address']
            ?? $request->input('address')
            ?? '-';

        $order = DB::transaction(function () use (
            $request,
            $cart,
            $validated,
            $selectedId,
            $shippingCourier,
            $shippingServiceName,
            $shippingEta,
            $shippingCost,
            $recipientPhone,
            $shippingAddress
        ) {
            $products = Product::whereIn('id', array_keys($cart))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $orderItemsData = [];

            foreach ($cart as $productId => $itemData) {
                $product = $products->get($productId);
                if (!$product) {
                    continue;
                }

                $quantity = is_array($itemData)
                    ? (int) ($itemData['quantity'] ?? $itemData['qty'] ?? 1)
                    : (int) $itemData;

                if ($quantity <= 0) {
                    continue;
                }

                if ($product->stock < $quantity) {
                    abort(422, "Stok produk {$product->name} tidak mencukupi.");
                }

                $price = (float) $product->price;
                $lineTotal = $price * $quantity;
                $subtotal += $lineTotal;

                $orderItemsData[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $lineTotal,
                ];
            }

            if (empty($orderItemsData)) {
                abort(422, 'Tidak ada item valid di dalam keranjang.');
            }

            $orderCode = 'ORD-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
            $grandTotal = $subtotal + $shippingCost;
            $now = now();

            $orderData = [
                'code' => $orderCode,
                'user_id' => $request->user()->id,
                'shipping_service_id' => $selectedId > 0 ? $selectedId : ($selectedService->id ?? null),
                'recipient_name' => $validated['recipient_name'] ?? $request->user()->name,
                'phone' => $recipientPhone,
                'address' => $shippingAddress,
                'shipping_courier' => $shippingCourier,
                'shipping_service' => $shippingServiceName,
                'shipping_eta' => $shippingEta,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'status' => 'pending',
                'ordered_at' => $now,
            ];

            if (Schema::hasTable('orders')) {
                $columns = Schema::getColumnListing('orders');
                $orderData = array_intersect_key($orderData, array_flip($columns));
            }

            $order = Order::create($orderData);

            foreach ($orderItemsData as $item) {
                /** @var \App\Models\Product $product */
                $product = $item['product'];
                $quantity = $item['quantity'];

                $itemDataPayload = [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $item['price'],
                    'quantity' => $quantity,
                    'subtotal' => $item['subtotal'],
                ];

                if (Schema::hasTable('order_items')) {
                    $itemColumns = Schema::getColumnListing('order_items');
                    $itemDataPayload = array_intersect_key($itemDataPayload, array_flip($itemColumns));
                }

                OrderItem::create($itemDataPayload);

                $product->decrement('stock', $quantity);

                $unitCost = (float) ($product->cost_price ?? $product->unit_cost ?? $product->price ?? 0);

                $movementPayload = [
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'OUT',
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'reference' => $orderCode,
                    'note' => "Checkout order {$orderCode}",
                    'movement_at' => $now,
                ];

                if (Schema::hasTable('stock_movements')) {
                    $movementColumns = Schema::getColumnListing('stock_movements');
                    $movementPayload = array_intersect_key($movementPayload, array_flip($movementColumns));
                }

                StockMovement::create($movementPayload);
            }

            $request->session()->forget(['cart', 'checkout_token']);

            return $order;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat dengan status pending.');
    }

    private function resolveShippingServices()
    {
        if (class_exists(ShippingService::class) && Schema::hasTable('shipping_services')) {
            $services = ShippingService::query()->get();
            if ($services->isNotEmpty()) {
                return $services;
            }
        }

        return collect([
            (object) [
                'id' => 1,
                'courier' => 'JNE',
                'service' => 'REG',
                'eta' => '2-3 hari',
                'cost' => 15000,
            ],
            (object) [
                'id' => 2,
                'courier' => 'J&T',
                'service' => 'EZ',
                'eta' => '2-3 hari',
                'cost' => 14000,
            ],
            (object) [
                'id' => 3,
                'courier' => 'SiCepat',
                'service' => 'BEST',
                'eta' => '1-2 hari',
                'cost' => 13000,
            ],
        ]);
    }
}
