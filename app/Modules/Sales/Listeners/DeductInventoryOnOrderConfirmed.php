<?php

namespace App\Modules\Sales\Listeners;

use App\Modules\Sales\Events\OrderStatusUpdated;
use App\Modules\Catalog\Services\InventoryService;

class DeductInventoryOnOrderConfirmed
{
    public function __construct(protected InventoryService $inventory) {}

    public function handle(OrderStatusUpdated $event)
    {
        $order = $event->order;

        if ($order->status !== 'processing') {
            return;
        }

        foreach ($order->items as $item) {
            if ($item->product_variant_id) {
                $variant = $item->variant;
                $this->inventory->adjustStock($variant, -$item->quantity);
                $this->inventory->releaseReservedStock($variant, $item->quantity);
            }
        }
    }
}
