<?php

namespace App\Http\Controllers\Web;

use App\Enums\ReplacementCarStatus;
use App\Http\Requests\ReplacementCarRequest;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ReplacementCar;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReplacementCarController extends BaseWebController
{
    public function index(): View
    {
        $replacementCars = ReplacementCar::with(['brand', 'carModel'])->latest()->paginate(20);

        return view('replacement-cars.index', compact('replacementCars'));
    }

    public function create(): View
    {
        return view('replacement-cars.create', [
            'statuses' => ReplacementCarStatus::cases(),
            'brands' => $this->brandsForForm(),
            'models' => $this->modelsForForm(),
        ]);
    }

    public function store(ReplacementCarRequest $request): RedirectResponse
    {
        ReplacementCar::create($this->payload($request));

        return redirect()->route('replacement-cars.index')
            ->with('success', __('admin.replacement_car_created'));
    }

    public function edit(ReplacementCar $replacementCar): View
    {
        return view('replacement-cars.edit', [
            'replacementCar' => $replacementCar,
            'statuses' => ReplacementCarStatus::cases(),
            'brands' => $this->brandsForForm(),
            'models' => $this->modelsForForm(),
        ]);
    }

    public function update(ReplacementCarRequest $request, ReplacementCar $replacementCar): RedirectResponse
    {
        $replacementCar->update($this->payload($request));

        return redirect()->route('replacement-cars.index')
            ->with('success', __('admin.replacement_car_updated'));
    }

    public function destroy(ReplacementCar $replacementCar): RedirectResponse
    {
        if ($replacementCar->rentals()->whereIn('status', ['active', 'returned'])->exists()) {
            return redirect()->route('replacement-cars.index')
                ->with('error', __('admin.replacement_car_has_rentals'));
        }

        $replacementCar->delete();

        return redirect()->route('replacement-cars.index')
            ->with('success', __('admin.replacement_car_deleted'));
    }

    private function brandsForForm()
    {
        return CarBrand::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function modelsForForm()
    {
        return CarModel::query()
            ->with('brand:id,name')
            ->orderBy('name')
            ->get(['id', 'car_brand_id', 'name']);
    }

    private function payload(ReplacementCarRequest $request): array
    {
        $data = $request->validated();
        $brand = CarBrand::findOrFail($data['car_brand_id']);
        $model = CarModel::where('car_brand_id', $brand->id)->findOrFail($data['car_model_id']);

        return [
            ...$data,
            'brand_name' => $brand->name,
            'model_name' => $model->name,
        ];
    }
}
