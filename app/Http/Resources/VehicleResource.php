<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'origin'       => $this->whenLoaded('origin', fn() => [
                'id'   => $this->origin->id,
                'name' => $this->origin->name,
            ]),
            'brand'        => $this->whenLoaded('brand', fn() => [
                'id'   => $this->brand->id,
                'name' => $this->brand->name,
            ]),
            'model'        => $this->whenLoaded('carModel', fn() => [
                'id'   => $this->carModel->id,
                'name' => $this->carModel->name,
            ]),
            'year'         => $this->year,
            'vehicle_type' => $this->vehicle_type,
            'vin'          => $this->vin,
            'plate_number' => $this->plate_number,
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
