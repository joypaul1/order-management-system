<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Inventory;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Seeder;

class CategoryAndProductSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Main categories
        $vehicles = Category::updateOrCreate(
            ['slug' => 'vehicles'],
            ['name' => 'Vehicles', 'parent_id' => null, 'is_active' => true]
        );

        $pickup = Category::updateOrCreate(
            ['slug' => 'pickup'],
            ['name' => 'Pickup', 'parent_id' => $vehicles->id, 'is_active' => true]
        );

        $truck = Category::updateOrCreate(
            ['slug' => 'truck'],
            ['name' => 'Truck', 'parent_id' => $vehicles->id, 'is_active' => true]
        );

        // 2. Products
        $product1 = Product::updateOrCreate(
            ['slug' => 'mahindra-maxximo-hd'],
            [
                'category_id' => $pickup->id,
                'name' => 'Mahindra Maxximo HD',
                'description' => 'Light commercial pickup – demo product',
                'base_price' => 950000,
                'is_active' => true,
            ]
        );

        $product2 = Product::updateOrCreate(
            ['slug' => 'dongfeng-captain-t'],
            [
                'category_id' => $truck->id,
                'name' => 'Dongfeng Captain T',
                'description' => 'Medium duty truck – demo product',
                'base_price' => 1850000,
                'is_active' => true,
            ]
        );

        // 3. Variants + Inventory for product1 (color/size-wise)
        $variantsData1 = [
            [
                'color' => 'White',
                'size' => 'Single Cabin',
                'price' => 950000,
                'quantity' => 10,
            ],
            [
                'color' => 'Silver',
                'size' => 'Single Cabin',
                'price' => 960000,
                'quantity' => 5,
            ],
            [
                'color' => null, // only size-wise
                'size' => 'Double Cabin',
                'price' => 1050000,
                'quantity' => 3,
            ],
        ];

        foreach ($variantsData1 as $row) {
            $variant = ProductVariant::updateOrCreate(
                [
                    'product_id' => $product1->id,
                    'color' => $row['color'],
                    'size' => $row['size'],
                ],
                [
                    'price' => $row['price'],
                    'is_active' => true,
                ]
            );

            Inventory::updateOrCreate(
                ['product_variant_id' => $variant->id],
                [
                    'quantity' => $row['quantity'],
                    'reserved_quantity' => 0,
                    'low_stock_threshold' => 2,
                ]
            );
        }

        // 4. Variants + Inventory for product2 (only color-wise)
        $variantsData2 = [
            [
                'color' => 'Blue',
                'size' => null,
                'price' => 1850000,
                'quantity' => 4,
            ],
            [
                'color' => 'Red',
                'size' => null,
                'price' => 1865000,
                'quantity' => 2,
            ],
        ];

        foreach ($variantsData2 as $row) {
            $variant = ProductVariant::updateOrCreate(
                [
                    'product_id' => $product2->id,
                    'color' => $row['color'],
                    'size' => $row['size'],
                ],
                [
                    'price' => $row['price'],
                    'is_active' => true,
                ]
            );

            Inventory::updateOrCreate(
                ['product_variant_id' => $variant->id],
                [
                    'quantity' => $row['quantity'],
                    'reserved_quantity' => 0,
                    'low_stock_threshold' => 2,
                ]
            );
        }
    }
}
