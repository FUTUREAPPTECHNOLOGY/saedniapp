<?php

namespace App\Actions\Rental;

use App\Enums\RentalStatus;
use App\Models\CarRental;
use Illuminate\Validation\ValidationException;

class RequestRentalReturn
{
    public function execute(CarRental $rental): CarRental
    {
        if ($rental->isReturnRequested()) {
            return $rental;
        }

        if (!$rental->isActive()) {
            throw ValidationException::withMessages([
                'rental' => [__('messages.rental_not_active')],
            ]);
        }

        $rental->update([
            'status' => RentalStatus::RETURN_REQUESTED,
        ]);

        return $rental->fresh(['payments', 'replacementCar']);
    }
}
