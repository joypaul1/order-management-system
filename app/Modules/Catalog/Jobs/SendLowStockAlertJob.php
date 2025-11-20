<?php
namespace App\Modules\Catalog\Jobs;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Inventory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendLowStockAlertJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected ProductVariant $variant,
        protected Inventory $inventory
    ) {}

    public function handle()
    {
        // send notification/email/log…
    }
}
