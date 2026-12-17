<?php

namespace App\Console\Commands;

use App\Services\Inventory\ExpireInventoryReservations;
use Illuminate\Console\Command;

class ExpireInventoryReservationsCommand extends Command
{
    protected $signature = 'inventory:expire-reservations';

    protected $description = 'Release expired inventory reservations.';

    public function handle(ExpireInventoryReservations $expireInventoryReservations): int
    {
        $expiredCount = $expireInventoryReservations->run();
        $this->info(__('Expired :count inventory reservation(s).', ['count' => $expiredCount]));

        return self::SUCCESS;
    }
}
