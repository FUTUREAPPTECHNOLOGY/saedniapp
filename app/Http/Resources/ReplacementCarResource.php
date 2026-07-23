<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReplacementCarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'car_brand_id' => $this->car_brand_id,
            'car_model_id' => $this->car_model_id,
            'brand_name'   => $this->brand_name,
            'model_name'   => $this->model_name,
            'year'         => $this->year,
            'plate_number' => $this->plate_number,
            'vin'          => $this->vin,
            'color'        => $this->color,
            'daily_rate'   => $this->daily_rate,
            'status'       => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
        ];
    }
}
