<?php

namespace App\Actions\Report;

use App\Models\Booking;
use App\Models\Report;

class CreateReport
{
    public function execute(Booking $booking): Report
    {
        return Report::create([
            'booking_id' => $booking->id,
            'user_id'    => $booking->user_id,
            'status'     => 'draft',
        ]);
    }
}
