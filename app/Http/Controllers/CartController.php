<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $items = $this->items();
        $subtotal = $this->subtotal($items);

        return view('cart.index', compact('items', 'subtotal'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active && $product->stock > 0, 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:' . $product->stock],
        ]);

        $cart = session('cart', []);
        $currentQty = $cart[$product->id]['quantity'] ?? 0;
        $newQty = min($product->stock, $currentQty + $validated['quantity']);

        $cart[$product->id] = [
            'product_id' => $product->id,
            'quantity' => $newQty,
        ];

        session(['cart' => $cart]);

        return redirect()->route('cart.index')->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:' . $product->stock],
        ]);

        $cart = session('cart', []);

        if ($validated['quantity'] === 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = [
                'product_id' => $product->id,
                'quantity' => min($product->stock, $validated['quantity']),
            ];
        }

        session(['cart' => $cart]);

        return redirect()->route('cart.index')->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$product->id]);
        session(['cart' => $cart]);

        return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
    }

    private function items(): array
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return [];
        }

        $products = Product::with('category')
            ->whereIn('id', array_keys($cart))
            ->active()
            ->get()
            ->keyBy('id');

        $items = [];
        $cleanCart = [];

        foreach ($cart as $productId => $entry) {
            $product = $products->get((int) $productId);
            if (! $product || $product->stock <= 0) {
                continue;
            }

            $qty = min((int) ($entry['quantity'] ?? 1), $product->stock);
            $lineTotal = (float) $product->price * $qty;

            $items[] = [
                'product' => $product,
                'quantity' => $qty,
                'line_total' => $lineTotal,
            ];

            $cleanCart[$product->id] = [
                'product_id' => $product->id,
                'quantity' => $qty,
            ];
        }

        session(['cart' => $cleanCart]);

        return $items;
    }

    private function subtotal(array $items): float
    {
        return array_sum(array_column($items, 'line_total'));
    }
}
