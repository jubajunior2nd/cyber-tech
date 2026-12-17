<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;

class PruneGuestCarts extends Command
{
    protected $signature = 'cart:prune-guest';

    protected $description = 'Delete expired guest carts without removing signed-in customer carts';

    public function handle(): int
    {
        $retentionMinutes = max(1, (int) config('session.lifetime', 120));
        $deleted = Cart::query()
            ->whereNull('user_id')
            ->whereNotNull('guest_token_hash')
            ->where('updated_at', '<', now()->subMinutes($retentionMinutes))
            ->delete();

        $this->info("Deleted {$deleted} expired guest cart(s).");

        return self::SUCCESS;
    }
}
