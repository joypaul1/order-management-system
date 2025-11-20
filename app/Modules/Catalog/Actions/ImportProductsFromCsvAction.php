<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Inventory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ImportProductsFromCsvAction
{
    public function execute(UploadedFile $file): int
    {
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            throw new \RuntimeException('Unable to read CSV');
        }

        $header = fgetcsv($handle); // first row as header

        $count = 0;

        DB::transaction(function () use ($handle, $header, &$count) {
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);

                // expected columns: category, product_name, description, base_price, color, size, variant_price, quantity

                $category = Category::firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($data['category'] ?? 'uncategorized')],
                    ['name' => $data['category'] ?? 'Uncategorized']
                );

                $product = Product::firstOrCreate(
                    ['name' => $data['product_name']],
                    [
                        'category_id' => $category->id,
                        'description' => $data['description'] ?? null,
                        'base_price'  => $data['base_price'] ?? 0,
                        'is_active'   => true,
                    ]
                );

                $variant = ProductVariant::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'color'      => $data['color'] ?? null,
                        'size'       => $data['size'] ?? null,
                    ],
                    [
                        'price'     => $data['variant_price'] ?? $product->base_price,
                        'is_active' => true,
                    ]
                );

                Inventory::updateOrCreate(
                    ['product_variant_id' => $variant->id],
                    [
                        'quantity'            => (int)($data['quantity'] ?? 0),
                        'reserved_quantity'   => 0,
                        'low_stock_threshold' => 2,
                    ]
                );

                $count++;
            }
        });

        fclose($handle);

        return $count;
    }
}
