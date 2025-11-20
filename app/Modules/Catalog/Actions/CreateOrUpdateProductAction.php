<?php


namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Repositories\ProductRepositoryInterface;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\InventoryService;
use Illuminate\Support\Facades\DB;

class CreateOrUpdateProductAction
{
    public function __construct(
        protected ProductRepositoryInterface $products,
        protected InventoryService $inventoryService
    ) {}

    public function execute(array $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product) {
            if ($product) {
                $product = $this->products->update($product, $data);
            } else {
                $product = $this->products->create($data);
            }

            // handle variants (color/size wise products)
            if (!empty($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $variantData) {
                    $variant = isset($variantData['id'])
                        ? ProductVariant::findOrFail($variantData['id'])
                        : new ProductVariant(['product_id' => $product->id]);

                    $variant->fill([
                        'color' => $variantData['color'] ?? null,
                        'size' => $variantData['size'] ?? null,
                        'price' => $variantData['price'] ?? $product->base_price,
                        'is_active' => $variantData['is_active'] ?? true,
                    ]);

                    $variant->save();

                    if (isset($variantData['quantity'])) {
                        $this->inventoryService->adjustStock($variant, (int) $variantData['quantity']);
                    }
                }
            }

            return $product->load('variants.inventory');
        });
    }
}
