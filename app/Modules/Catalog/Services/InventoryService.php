<?php


namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Inventory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Jobs\SendLowStockAlertJob;

class InventoryService
{
    public function adjustStock(ProductVariant $variant, int $qtyChange): Inventory
    {
        $inventory = $variant->inventory ?? new Inventory(['product_variant_id' => $variant->id]);

        $inventory->quantity += $qtyChange;

        if ($inventory->quantity < 0) {
            throw new \RuntimeException('Insufficient stock');
        }

        $inventory->save();

        if ($inventory->quantity <= $inventory->low_stock_threshold) {
            dispatch(new SendLowStockAlertJob($variant, $inventory));
        }

        return $inventory;
    }

    public function reserveStock(ProductVariant $variant, int $qty): Inventory
    {
        $inventory = $variant->inventory;

        if (!$inventory || $inventory->availableQuantity() < $qty) {
            throw new \RuntimeException('Not enough available stock');
        }

        $inventory->reserved_quantity += $qty;
        $inventory->save();

        return $inventory;
    }

    public function releaseReservedStock(ProductVariant $variant, int $qty): Inventory
    {
        $inventory = $variant->inventory;
        if (!$inventory) {
            return $inventory;
        }

        $inventory->reserved_quantity -= $qty;
        if ($inventory->reserved_quantity < 0) {
            $inventory->reserved_quantity = 0;
        }
        $inventory->save();

        return $inventory;
    }
}
