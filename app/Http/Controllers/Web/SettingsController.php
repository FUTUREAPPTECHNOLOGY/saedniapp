<?php

namespace App\Http\Controllers\Web;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends BaseWebController
{
    public function index(): View
    {
        $capacities = [];
        foreach (range(0, 6) as $dow) {
            $capacities[$dow] = (int) Setting::get("daily_booking_capacity_{$dow}", 20);
        }

        $settings = [
            'daily_booking_capacities' => $capacities,
            'towing_full_price'        => Setting::get('towing_full_price', 300.00),
            'rental_daily_rate'        => Setting::get('rental_daily_rate', 130.00),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_booking_capacity'   => ['required', 'array', 'size:7'],
            'daily_booking_capacity.*' => ['required', 'integer', 'min:0', 'max:100'],
            'towing_full_price'        => ['required', 'numeric', 'min:0'],
            'rental_daily_rate'        => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($validated['daily_booking_capacity'] as $dow => $capacity) {
            Setting::set("daily_booking_capacity_{$dow}", $capacity, 'integer');
        }
        Setting::set('towing_full_price', $validated['towing_full_price'], 'decimal');
        Setting::set('rental_daily_rate', $validated['rental_daily_rate'], 'decimal');

        return redirect()->route('settings.index')->with('success', __('admin.settings_updated'));
    }
}
