<?php

namespace App\Console\Commands;

use App\Actions\Booking\ExpireBookings;
use Illuminate\Console\Command;

class ExpireBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';
    protected $description = 'Cancel pending/confirmed bookings whose scheduled date has passed';

    public function handle(ExpireBookings $action): int
    {
        $count = $action->execute();
        $this->info("Expired {$count} booking(s).");
        return self::SUCCESS;
    }
}
