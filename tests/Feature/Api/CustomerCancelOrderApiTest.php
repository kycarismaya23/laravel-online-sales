<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerCancelOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::create([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan-uji@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-CANCEL-001',
            'name' => 'Mouse Wireless',
            'slug' => 'mouse-wireless-cancel',
            'description' => 'Produk untuk pengujian pembatalan',
            'price' => 150000,
            'stock' => 3,
            'is_active' => true,
        ]);
    }

    private function createOrder(User $customer, Product $product, string $status = 'pending'): Order
    {
        $order = Order::create([
            'code' => 'ORD-CANCEL-001',
            'user_id' => $customer->id,
            'shipping_service_id' => null,
            'recipient_name' => $customer->name,
            'phone' => '081234567890',
            'address' => 'Purwokerto',
            'shipping_courier' => 'JNE',
            'shipping_service' => 'REG',
            'shipping_eta' => '2-3 hari',
            'subtotal' => 300000,
            'shipping_cost' => 20000,
            'grand_total' => 320000,
            'status' => $status,
            'ordered_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 150000,
            'quantity' => 2,
            'subtotal' => 300000,
        ]);

        return $order;
    }

    public function test_customer_can_cancel_pending_order_and_stock_is_restored(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        $order = $this->createOrder($customer, $product);

        Sanctum::actingAs($customer, ['customer']);

        $response = $this->patchJson(
            "/api/v1/orders/{$order->id}/cancel"
        );

        $response->assertOk()
            ->assertJsonPath('message', 'Pesanan berhasil dibatalkan dan stok dikembalikan.')
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(5, $product->fresh()->stock);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $customer->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'type' => 'IN',
            'quantity' => 2,
        ]);
    }

    public function test_customer_cannot_cancel_confirmed_order(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        $order = $this->createOrder($customer, $product, 'confirmed');

        Sanctum::actingAs($customer, ['customer']);

        $response = $this->patchJson(
            "/api/v1/orders/{$order->id}/cancel"
        );

        $response->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Hanya pesanan pending milik Anda yang dapat dibatalkan.'
            );

        $this->assertSame(3, $product->fresh()->stock);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'reference' => 'CUSTOMER-CANCEL-' . $order->code,
        ]);
    }
}
