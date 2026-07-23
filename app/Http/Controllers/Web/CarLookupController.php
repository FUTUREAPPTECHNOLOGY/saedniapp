<?php

namespace App\Http\Controllers\Web;

use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarLookupController extends BaseWebController
{
    // ─── Origins ────────────────────────────────────────────────────

    public function origins(): View
    {
        $origins = ManufacturerOrigin::withCount('brands')->latest()->get();
        return view('car-lookups.origins', compact('origins'));
    }

    public function storeOrigin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
        ]);

        ManufacturerOrigin::create(['name' => ['ar' => $data['name_ar'], 'en' => $data['name_en']]]);

        return back()->with('success', 'تمت إضافة المصدر');
    }

    public function destroyOrigin(ManufacturerOrigin $origin): RedirectResponse
    {
        $origin->delete();
        return back()->with('success', 'تم الحذف');
    }

    // ─── Brands ─────────────────────────────────────────────────────

    public function brands(ManufacturerOrigin $origin): View
    {
        $brands = $origin->brands()->withCount('models')->latest()->get();
        return view('car-lookups.brands', compact('origin', 'brands'));
    }

    public function storeBrand(Request $request, ManufacturerOrigin $origin): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
        ]);

        $origin->brands()->create(['name' => ['ar' => $data['name_ar'], 'en' => $data['name_en']]]);

        return back()->with('success', 'تمت إضافة الماركة');
    }

    public function destroyBrand(CarBrand $brand): RedirectResponse
    {
        $originId = $brand->manufacturer_origin_id;
        $brand->delete();
        return redirect()->route('car-lookups.brands', $originId)->with('success', 'تم الحذف');
    }

    // ─── Models ─────────────────────────────────────────────────────

    public function models(CarBrand $brand): View
    {
        $models = $brand->models()->latest()->get();
        return view('car-lookups.models', compact('brand', 'models'));
    }

    public function storeModel(Request $request, CarBrand $brand): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
        ]);

        $brand->models()->create(['name' => ['ar' => $data['name_ar'], 'en' => $data['name_en']]]);

        return back()->with('success', 'تمت إضافة الموديل');
    }

    public function destroyModel(CarModel $model): RedirectResponse
    {
        $brandId = $model->car_brand_id;
        $model->delete();
        return redirect()->route('car-lookups.models', $brandId)->with('success', 'تم الحذف');
    }
}
