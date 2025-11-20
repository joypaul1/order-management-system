<?php

namespace App\Modules\Sales\Jobs;

use App\Modules\Sales\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendOrderEmailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function handle(): void
    {
        $order = $this->order->fresh(['items', 'user']);

        if (! $order->user || ! $order->user->email) {
            return;
        }

        Mail::raw(
            "Your order {$order->order_number} status: {$order->status}",
            function ($message) use ($order) {
                $message->to($order->user->email)
                    ->subject("Order {$order->order_number} status: {$order->status}");
            }
        );
    }
}
