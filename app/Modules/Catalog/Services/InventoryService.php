<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Jobs\SendLowStockAlertJob;
use App\Modules\Catalog\Models\Inventory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Every change re-reads the inventory row with a lock, so parallel orders
 * cannot both take the same stock.
 */
class InventoryService
{
    public function adjustStock(ProductVariant $variant, int $qtyChange): Inventory
    {
        return DB::transaction(function () use ($variant, $qtyChange) {
            $inventory = $this->lockedInventory($variant)
                ?? new Inventory(['product_variant_id' => $variant->id, 'quantity' => 0]);

            $inventory->quantity += $qtyChange;
            if ($inventory->quantity < 0) {
                throw new BusinessRuleException('Insufficient stock');
            }
            $inventory->save();

            if ($inventory->quantity <= $inventory->low_stock_threshold) {
                dispatch(new SendLowStockAlertJob($variant, $inventory))->afterCommit();
            }

            return $inventory;
        });
    }

    public function reserveStock(ProductVariant $variant, int $qty): Inventory
    {
        return DB::transaction(function () use ($variant, $qty) {
            $inventory = $this->lockedInventory($variant);
            if (! $inventory || $inventory->availableQuantity() < $qty) {
                throw new BusinessRuleException('Not enough available stock');
            }

            $inventory->reserved_quantity += $qty;
            $inventory->save();

            return $inventory;
        });
    }

    public function releaseReservedStock(ProductVariant $variant, int $qty): ?Inventory
    {
        return DB::transaction(function () use ($variant, $qty) {
            $inventory = $this->lockedInventory($variant);
            if (! $inventory) {
                return null;
            }

            $inventory->reserved_quantity = max(0, $inventory->reserved_quantity - $qty);
            $inventory->save();

            return $inventory;
        });
    }

    private function lockedInventory(ProductVariant $variant): ?Inventory
    {
        return Inventory::where('product_variant_id', $variant->id)->lockForUpdate()->first();
    }
}
