<?php

namespace App\Console\Commands;

use App\Services\AutoCheckoutService;
use Illuminate\Console\Command;

class AutoCheckoutExpiredBookingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:auto-checkout';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis mengubah status booking ruangan yang melewati waktu selesai menjadi check-out (selesai)';

    public function handle(AutoCheckoutService $autoCheckout): int
    {
        $count = $autoCheckout->processExpiredCheckins();

        $this->info("Auto check-out selesai: {$count} transaksi ruangan diperbarui.");

        return self::SUCCESS;
    }
}
