<?php

namespace App\Console\Commands;

use App\Services\Booking;
use Illuminate\Console\Command;

/** Releases online bookings that were not paid within the 15-minute hold (status pending_payment -> expired). */
class ExpireHolds extends Command
{
    protected $signature = 'salapp:expire-holds';

    protected $description = 'Release unpaid online bookings whose 15 minute hold ran out';

    public function handle(Booking $booking): int
    {
        $this->info('Expired '.$booking->expireHolds().' unpaid bookings.');

        return self::SUCCESS;
    }
}
