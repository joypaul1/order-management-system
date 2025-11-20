<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Models\OrderItem;
use App\Modules\Identity\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@example.com')->first();
        $product  = Product::where('slug', 'mahindra-maxximo-hd')->first();

        if (! $customer || ! $product) {
            return;
        }

        // Pick one variant
        $variant = $product->variants()->first();
        if (! $variant) {
            return;
        }

        $quantity   = 1;
        $unitPrice  = $variant->price ?? $product->base_price;
        $lineTotal  = $unitPrice * $quantity;

        $order = Order::updateOrCreate(
            ['order_number' => 'ORD-' . Str::upper(Str::random(6))],
            [
                'user_id'      => $customer->id,
                'total_amount' => $lineTotal,
                'status'       => 'pending',
            ]
        );

        OrderItem::updateOrCreate(
            [
                'order_id'          => $order->id,
                'product_id'        => $product->id,
                'product_variant_id'=> $variant->id,
            ],
            [
                'quantity'   => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]
        );
    }
}
