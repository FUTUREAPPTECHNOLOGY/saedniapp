<?php

namespace App\Console\Commands;

use App\Actions\Booking\RemindUpcomingBookings;
use Illuminate\Console\Command;

class RemindUpcomingBookingsCommand extends Command
{
    protected $signature = 'bookings:remind';
    protected $description = 'Send reminder notifications for bookings scheduled tomorrow';

    public function handle(RemindUpcomingBookings $action): int
    {
        $count = $action->execute();
        $this->info("Sent reminders for {$count} booking(s).");
        return self::SUCCESS;
    }
}
