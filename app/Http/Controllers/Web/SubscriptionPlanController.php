<?php

namespace App\Http\Controllers\Web;

use App\Enums\PlanType;
use App\Models\ManufacturerOrigin;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionPlanController extends BaseWebController
{
    public function index(): View
    {
        $plans = SubscriptionPlan::with('originPrices.origin')->latest()->get();
        return view('subscription-plans.index', compact('plans'));
    }

    public function create(): View
    {
        $types = PlanType::cases();
        $origins = ManufacturerOrigin::orderBy('id')->get();
        $defaultTowingPrice = 0;
        $defaultRentalCarPrice = 0;
        $towingFullPrice = Setting::get('towing_full_price', 300.00);
        $rentalDailyRate = Setting::get('rental_daily_rate', 130.00);

        return view('subscription-plans.create', compact('types', 'origins', 'defaultTowingPrice', 'defaultRentalCarPrice', 'towingFullPrice', 'rentalDailyRate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'             => ['required', 'in:agency,commercial'],
            'name_ar'          => ['required', 'string', 'max:100'],
            'name_en'          => ['required', 'string', 'max:100'],
            'origin_prices'    => ['required', 'array'],
            'origin_prices.*'  => ['nullable', 'numeric', 'min:0'],
            'towing_price'     => ['nullable', 'numeric', 'min:0'],
            'rental_car_price' => ['nullable', 'numeric', 'min:0'],
            'inspection_fee'   => ['nullable', 'numeric', 'min:0'],
            'image_ar'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
            'image_en'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
            'is_active'        => ['nullable', 'boolean'],
        ]);

        $originPrices = $this->validatedOriginPrices($data['origin_prices']);

        DB::transaction(function () use ($data, $request, $originPrices): void {
            $planData = [
                'type'             => $data['type'],
                'name'             => ['ar' => $data['name_ar'], 'en' => $data['name_en']],
                'towing_price'     => $data['towing_price'] ?? 0,
                'rental_car_price' => $data['rental_car_price'] ?? 0,
                'inspection_fee'   => $data['inspection_fee'] ?? 0,
                'is_active'        => isset($data['is_active']),
            ];

            if ($request->hasFile('image_ar')) {
                $file = $request->file('image_ar');
                $filename = 'plans/' . $file->hashName();
                $file->move(public_path('plans'), $file->hashName());
                $planData['image_ar'] = $filename;
            }
            if ($request->hasFile('image_en')) {
                $file = $request->file('image_en');
                $filename = 'plans/' . $file->hashName();
                $file->move(public_path('plans'), $file->hashName());
                $planData['image_en'] = $filename;
            }

            $plan = SubscriptionPlan::create($planData);
            $this->syncOriginPrices($plan, $originPrices);
        });

        return redirect()->route('subscription-plans.index')
            ->with('success', 'تمت إضافة الباقة بنجاح');
    }

    public function edit(SubscriptionPlan $subscriptionPlan): View
    {
        $types = PlanType::cases();
        $origins = ManufacturerOrigin::orderBy('id')->get();
        $subscriptionPlan->load('originPrices');
        $defaultTowingPrice = 0;
        $defaultRentalCarPrice = 0;
        $towingFullPrice = Setting::get('towing_full_price', 300.00);
        $rentalDailyRate = Setting::get('rental_daily_rate', 130.00);

        return view('subscription-plans.edit', [
            'plan' => $subscriptionPlan,
            'types' => $types,
            'origins' => $origins,
            'defaultTowingPrice' => $defaultTowingPrice,
            'defaultRentalCarPrice' => $defaultRentalCarPrice,
            'towingFullPrice' => $towingFullPrice,
            'rentalDailyRate' => $rentalDailyRate,
        ]);
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $data = $request->validate([
            'type'             => ['required', 'in:agency,commercial'],
            'name_ar'          => ['required', 'string', 'max:100'],
            'name_en'          => ['required', 'string', 'max:100'],
            'origin_prices'    => ['required', 'array'],
            'origin_prices.*'  => ['nullable', 'numeric', 'min:0'],
            'towing_price'     => ['nullable', 'numeric', 'min:0'],
            'rental_car_price' => ['nullable', 'numeric', 'min:0'],
            'inspection_fee'   => ['nullable', 'numeric', 'min:0'],
            'image_ar'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
            'image_en'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
            'is_active'        => ['nullable', 'boolean'],
        ]);

        $originPrices = $this->validatedOriginPrices($data['origin_prices']);

        DB::transaction(function () use ($data, $request, $subscriptionPlan, $originPrices): void {
            $planData = [
                'type'             => $data['type'],
                'name'             => ['ar' => $data['name_ar'], 'en' => $data['name_en']],
                'towing_price'     => $data['towing_price'] ?? 0,
                'rental_car_price' => $data['rental_car_price'] ?? 0,
                'inspection_fee'   => $data['inspection_fee'] ?? 0,
                'is_active'        => isset($data['is_active']),
            ];

            if ($request->hasFile('image_ar')) {
                if ($subscriptionPlan->image_ar && file_exists(public_path($subscriptionPlan->image_ar))) {
                    unlink(public_path($subscriptionPlan->image_ar));
                }
                $file = $request->file('image_ar');
                $filename = 'plans/' . $file->hashName();
                $file->move(public_path('plans'), $file->hashName());
                $planData['image_ar'] = $filename;
            }
            if ($request->hasFile('image_en')) {
                if ($subscriptionPlan->image_en && file_exists(public_path($subscriptionPlan->image_en))) {
                    unlink(public_path($subscriptionPlan->image_en));
                }
                $file = $request->file('image_en');
                $filename = 'plans/' . $file->hashName();
                $file->move(public_path('plans'), $file->hashName());
                $planData['image_en'] = $filename;
            }

            $subscriptionPlan->update($planData);
            $this->syncOriginPrices($subscriptionPlan, $originPrices);
        });

        return redirect()->route('subscription-plans.index')
            ->with('success', 'تم تحديث الباقة بنجاح');
    }

    public function destroy(SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        if ($subscriptionPlan->subscriptions()->exists()) {
            return redirect()->route('subscription-plans.index')
                ->with('error', 'لا يمكن حذف الباقة لوجود اشتراكات مرتبطة بها. يمكنك تعطيلها بدلاً من ذلك.');
        }

        if ($subscriptionPlan->image_ar && file_exists(public_path($subscriptionPlan->image_ar))) {
            unlink(public_path($subscriptionPlan->image_ar));
        }
        if ($subscriptionPlan->image_en && file_exists(public_path($subscriptionPlan->image_en))) {
            unlink(public_path($subscriptionPlan->image_en));
        }

        $subscriptionPlan->delete();
        return redirect()->route('subscription-plans.index')
            ->with('success', 'تم حذف الباقة');
    }

    private function validatedOriginPrices(array $input): array
    {
        $originIds = ManufacturerOrigin::pluck('id')->map(fn ($id) => (int) $id)->all();
        $prices = [];

        foreach ($originIds as $originId) {
            $value = $input[$originId] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $prices[$originId] = (float) $value;
        }

        if ($prices === []) {
            throw ValidationException::withMessages([
                'origin_prices' => [__('admin.origin_prices_required')],
            ]);
        }

        return $prices;
    }

    private function syncOriginPrices(SubscriptionPlan $plan, array $prices): void
    {
        foreach (ManufacturerOrigin::pluck('id') as $originId) {
            $price = $prices[(int) $originId] ?? null;

            SubscriptionPlanOriginPrice::updateOrCreate(
                [
                    'subscription_plan_id'   => $plan->id,
                    'manufacturer_origin_id' => $originId,
                ],
                [
                    'base_price' => $price ?? 0,
                    'is_active'  => $price !== null,
                ]
            );
        }
    }
}
