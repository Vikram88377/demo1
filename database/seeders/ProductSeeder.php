<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Wireless Headphones',
                'description' => 'Comfortable wireless headphones.',
                'price' => 2499,
                'stock' => 20,
            ],
            [
                'name' => 'Smart Watch',
                'description' => 'Fitness and notification smart watch.',
                'price' => 3999,
                'stock' => 15,
            ],
            [
                'name' => 'Mechanical Keyboard',
                'description' => 'Mechanical keyboard for developers.',
                'price' => 2999,
                'stock' => 10,
            ],
            [
                'name' => 'Gaming Mouse',
                'description' => 'Adjustable DPI gaming mouse.',
                'price' => 1499,
                'stock' => 25,
            ],
            [
                'name' => 'Laptop Stand',
                'description' => 'Adjustable aluminium laptop stand.',
                'price' => 1199,
                'stock' => 30,
            ],
            [
                'name' => 'USB-C Hub',
                'description' => 'Multi-port USB-C hub.',
                'price' => 1899,
                'stock' => 18,
            ],
        ];

        foreach ($products as $product) {
            Product::create([
                ...$product,
                'slug' => Str::slug($product['name']),
                'status' => true,
            ]);
        }
    }
}