<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Events\OrderStatusUpdated;
use App\Modules\Sales\Events\OrderCancelled;
use App\Modules\Catalog\Services\InventoryService;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatusAction
{
    // allowed transitions
    protected array $workflow = [
        'pending'    => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped'    => ['delivered'],
        'delivered'  => [],
        'cancelled'  => [],
    ];

    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function execute(Order $order, string $newStatus): Order
    {
        $oldStatus = $order->status;

        if (! isset($this->workflow[$oldStatus]) ||
            ! in_array($newStatus, $this->workflow[$oldStatus])) {
            throw new \RuntimeException("Invalid status transition {$oldStatus} → {$newStatus}");
        }

        return DB::transaction(function () use ($order, $oldStatus, $newStatus) {
            // inventory logic
            if ($oldStatus === 'pending' && $newStatus === 'processing') {
                // deduct reserved stock
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        $variant = $item->variant;
                        $this->inventoryService->adjustStock($variant, -$item->quantity);
                        $this->inventoryService->releaseReservedStock($variant, $item->quantity);
                    }
                }
            }

            if (in_array($newStatus, ['cancelled'])) {
                // restore reserved stock and/or deducted stock
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        $variant = $item->variant;

                        if ($oldStatus === 'pending') {
                            // only reserved
                            $this->inventoryService->releaseReservedStock($variant, $item->quantity);
                        } elseif ($oldStatus === 'processing') {
                            // already deducted, so add back
                            $this->inventoryService->adjustStock($variant, $item->quantity);
                        }
                    }
                }
            }

            $order->status = $newStatus;
            $order->save();

            $order->refresh()->load('items');

            event(new OrderStatusUpdated($order, $oldStatus));

            if ($newStatus === 'cancelled') {
                event(new OrderCancelled($order));
            }

            return $order;
        });
    }
}
