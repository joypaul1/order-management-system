<?php

namespace App\Modules\Sales\Listeners;

use App\Modules\Sales\Events\OrderCreated;
use App\Modules\Sales\Events\OrderStatusUpdated;
use App\Modules\Sales\Jobs\SendOrderEmailJob;

class SendOrderEmailNotification
{
    public function handle($event): void
    {
        $order = $event->order;

        dispatch(new SendOrderEmailJob($order));
    }
}
