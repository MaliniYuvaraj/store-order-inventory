<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            // Featured items matching the assignment wireframe
            ['name' => 'Colgate Toothpaste', 'code' => 'PRD-1001', 'price' => 50.00, 'tax_percentage' => 8.00, 'stock_on_hand' => 45],
            ['name' => 'Parle-G Biscuit', 'code' => 'PRD-1002', 'price' => 10.00, 'tax_percentage' => 8.00, 'stock_on_hand' => 120],
            ['name' => 'Bread', 'code' => 'PRD-1003', 'price' => 40.00, 'tax_percentage' => 5.00, 'stock_on_hand' => 4],
            ['name' => 'Milk 1L', 'code' => 'PRD-1004', 'price' => 60.00, 'tax_percentage' => 0.00, 'stock_on_hand' => 9],
            ['name' => 'Eggs (12)', 'code' => 'PRD-1005', 'price' => 84.00, 'tax_percentage' => 0.00, 'stock_on_hand' => 2],

            // Additional retail catalog items
            ['name' => 'Basmati Rice 1kg', 'code' => 'PRD-1006', 'price' => 125.00, 'tax_percentage' => 5.00, 'stock_on_hand' => 30],
            ['name' => 'Sunflower Oil 1L', 'code' => 'PRD-1007', 'price' => 155.00, 'tax_percentage' => 5.00, 'stock_on_hand' => 22],
            ['name' => 'Tata Tea Gold 250g', 'code' => 'PRD-1008', 'price' => 140.00, 'tax_percentage' => 5.00, 'stock_on_hand' => 18],
            ['name' => 'Dettol Soap (Pack of 3)', 'code' => 'PRD-1009', 'price' => 110.00, 'tax_percentage' => 18.00, 'stock_on_hand' => 35],
            ['name' => 'Shampoo 180ml', 'code' => 'PRD-1010', 'price' => 180.00, 'tax_percentage' => 18.00, 'stock_on_hand' => 14],
            ['name' => 'Sugar 1kg', 'code' => 'PRD-1011', 'price' => 48.00, 'tax_percentage' => 5.00, 'stock_on_hand' => 60],
            ['name' => 'Mineral Water 1L', 'code' => 'PRD-1012', 'price' => 20.00, 'tax_percentage' => 12.00, 'stock_on_hand' => 80],
            ['name' => 'Butter 100g', 'code' => 'PRD-1013', 'price' => 58.00, 'tax_percentage' => 12.00, 'stock_on_hand' => 7],
            ['name' => 'Instant Coffee 50g', 'code' => 'PRD-1014', 'price' => 165.00, 'tax_percentage' => 18.00, 'stock_on_hand' => 16],
            ['name' => 'Dark Chocolate Bar', 'code' => 'PRD-1015', 'price' => 95.00, 'tax_percentage' => 18.00, 'stock_on_hand' => 12],
        ];

        foreach ($catalog as $item) {
            Product::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'tax_percentage' => $item['tax_percentage'],
                    'stock_on_hand' => $item['stock_on_hand'],
                    'is_active' => true,
                ]
            );
        }
    }
}
