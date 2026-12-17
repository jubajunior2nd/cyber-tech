<?php

namespace App\Console\Commands;

use App\Services\Orders\ExpirePendingCodOrders;
use Illuminate\Console\Command;

class ExpirePendingCodOrdersCommand extends Command
{
    protected $signature = 'orders:expire-pending-cod';

    protected $description = 'Expire unpaid COD orders and release their reserved inventory.';

    public function handle(ExpirePendingCodOrders $expirePendingCodOrders): int
    {
        $expiredCount = $expirePendingCodOrders->run();
        $this->info(__('Expired :count pending COD order(s).', ['count' => $expiredCount]));

        return self::SUCCESS;
    }
}
