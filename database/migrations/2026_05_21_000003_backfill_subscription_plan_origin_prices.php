<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $documentPrices = [
            'European' => ['agency' => 7777, 'commercial' => 5555],
            'German' => ['agency' => 5555, 'commercial' => 3333],
            'American' => ['agency' => 2222, 'commercial' => 1555],
            'Japanese / Korean' => ['agency' => 1999, 'commercial' => 1222],
            'Chinese' => ['agency' => 1666, 'commercial' => 1111],
        ];

        $origins = DB::table('manufacturer_origins')->get()->keyBy(function ($origin): ?string {
            $name = json_decode($origin->name, true);

            return $name['en'] ?? null;
        });

        $plans = DB::table('subscription_plans')->get();

        foreach ($plans as $plan) {
            foreach ($documentPrices as $originName => $prices) {
                $origin = $origins->get($originName);
                $basePrice = $prices[$plan->type] ?? null;

                if (!$origin || $basePrice === null) {
                    continue;
                }

                DB::table('subscription_plan_origin_prices')->updateOrInsert(
                    [
                        'subscription_plan_id'   => $plan->id,
                        'manufacturer_origin_id' => $origin->id,
                    ],
                    [
                        'base_price' => $basePrice,
                        'is_active'  => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        $originIds = DB::table('manufacturer_origins')
            ->whereIn('name->en', [
                'European',
                'German',
                'American',
                'Japanese / Korean',
                'Chinese',
            ])
            ->pluck('id');

        DB::table('subscription_plan_origin_prices')
            ->whereIn('manufacturer_origin_id', $originIds)
            ->delete();
    }
};
