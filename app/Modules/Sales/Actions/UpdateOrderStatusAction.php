<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Events\OrderStatusUpdated;
use App\Modules\Sales\Events\OrderCancelled;
use App\Modules\Catalog\Services\InventoryService;
use App\Modules\Shared\Exceptions\BusinessRuleException;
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
        return DB::transaction(function () use ($order, $newStatus) {
            // Lock the order: a repeated request must see the new status, not move stock twice
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load(['items' => fn ($query) => $query->orderBy('product_variant_id'), 'items.variant']);
            $oldStatus = $order->status;

            if (! in_array($newStatus, $this->workflow[$oldStatus] ?? [], true)) {
                throw new BusinessRuleException("Invalid status transition {$oldStatus} → {$newStatus}");
            }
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
