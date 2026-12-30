<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Models\OrderItem;
use App\Modules\Sales\Events\OrderCreated;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\InventoryService;
use App\Modules\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrderAction
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function execute(array $payload): Order
    {
        return DB::transaction(function () use ($payload) {
            $user = Auth::user();

            $itemsInput = $payload['items'] ?? [];

            if (empty($itemsInput)) {
                throw new BusinessRuleException('Order must have at least one item');
            }

            $totalAmount = 0;
            $orderItems  = [];

            // Lock variants in one fixed order, so two orders cannot deadlock each other
            usort($itemsInput, fn ($a, $b) => $a['product_variant_id'] <=> $b['product_variant_id']);

            // Reserve stock
            foreach ($itemsInput as $item) {
                $product = Product::findOrFail($item['product_id']);

                $variant = null;
                if (!empty($item['product_variant_id'])) {
                    $variant = ProductVariant::where('product_id', $product->id)
                        ->findOrFail($item['product_variant_id']);
                } else {
                    // optional: auto-pick base variant; for now require explicit id
                    throw new BusinessRuleException('product_variant_id is required');
                }

                $qty       = (int) $item['quantity'];
                $unitPrice = $variant->price ?? $product->base_price;
                $lineTotal = $unitPrice * $qty;

                // reserve stock (not yet deduct)
                $this->inventoryService->reserveStock($variant, $qty);

                $totalAmount += $lineTotal;

                $orderItems[] = compact('product', 'variant', 'qty', 'unitPrice', 'lineTotal');
            }

            $order = Order::create([
                'user_id'      => $user?->id,
                'order_number' => 'ORD-' . Str::upper(Str::random(8)),
                'total_amount' => $totalAmount,
                'status'       => 'pending',
            ]);

            foreach ($orderItems as $oi) {
                OrderItem::create([
                    'order_id'          => $order->id,
                    'product_id'        => $oi['product']->id,
                    'product_variant_id'=> $oi['variant']->id,
                    'quantity'          => $oi['qty'],
                    'unit_price'        => $oi['unitPrice'],
                    'line_total'        => $oi['lineTotal'],
                ]);
            }

            $order->load('items');

            event(new OrderCreated($order));

            return $order;
        });
    }
}
