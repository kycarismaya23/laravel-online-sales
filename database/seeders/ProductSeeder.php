<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $elektronik = Category::where('slug', 'elektronik')->firstOrFail();
        $aksesoris = Category::where('slug', 'aksesoris')->firstOrFail();

        $products = [
            [
                'category_id' => $elektronik->id,
                'sku' => 'PRD-001',
                'name' => 'Mouse Wireless Pro',
                'slug' => 'mouse-wireless-pro',
                'description' => null,
                'price' => 125000,
                'stock' => 0,
                'image' => null,
                'is_active' => true,
            ],
            [
                'category_id' => $aksesoris->id,
                'sku' => 'PRD-002',
                'name' => 'Mechanical Keyboard Mini',
                'slug' => 'mechanical-keyboard-mini',
                'description' => null,
                'price' => 350000,
                'stock' => 0,
                'image' => null,
                'is_active' => true,
            ],
            [
                'category_id' => $elektronik->id,
                'sku' => 'PRD-003',
                'name' => 'USB Hub 4 Port',
                'slug' => 'usb-hub-4-port',
                'description' => null,
                'price' => 85000,
                'stock' => 11,
                'image' => null,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(
                ['sku' => $product['sku']],
                $product
            );
        }
    }
}