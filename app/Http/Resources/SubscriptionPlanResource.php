<?php

namespace App\Http\Resources;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'type'              => [
                'value' => $this->type->value,
                'label' => $this->type->label(),
            ],
            'name'              => $this->name,
            'base_price'        => $this->effective_base_price !== null ? (float) $this->effective_base_price : null,
            'effective_origin_id' => $this->when(
                $this->effective_origin_id !== null,
                $this->effective_origin_id
            ),
            'towing_price'      => (float) $this->towing_price,
            'rental_car_price'  => (float) $this->rental_car_price,
            'service_prices'    => [
                'towing' => [
                    'without_subscription' => (float) Setting::get('towing_full_price', 300.00),
                    'with_subscription'    => (float) $this->towing_price,
                ],
                'rental_car' => [
                    'without_subscription' => (float) Setting::get('rental_daily_rate', 130.00),
                    'with_subscription'    => (float) $this->rental_car_price,
                    'unit'                 => 'day',
                ],
            ],
            'inspection_fee'    => (float) $this->inspection_fee,
            'details_image'     => $this->detailsImageUrl(),
        ];
    }

    private function detailsImageUrl(): ?string
    {
        $field = app()->getLocale() === 'ar' ? 'image_ar' : 'image_en';
        $path = $this->resource->{$field};

        return $path ? asset($path) : null;
    }
}
