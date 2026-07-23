<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarLookupController extends BaseApiController
{
    public function origins(): JsonResponse
    {
        $origins = ManufacturerOrigin::all(['id', 'name']);

        return $this->success($origins);
    }

    public function brands(Request $request): JsonResponse
    {
        $request->validate([
            'origin_id' => ['required', 'integer', 'exists:manufacturer_origins,id'],
        ]);

        $brands = CarBrand::where('manufacturer_origin_id', $request->integer('origin_id'))
            ->get(['id', 'manufacturer_origin_id', 'name']);

        return $this->success($brands);
    }

    public function models(Request $request): JsonResponse
    {
        $request->validate([
            'brand_id' => ['required', 'integer', 'exists:car_brands,id'],
        ]);

        $models = CarModel::where('car_brand_id', $request->integer('brand_id'))
            ->get(['id', 'car_brand_id', 'name']);

        return $this->success($models);
    }
}
