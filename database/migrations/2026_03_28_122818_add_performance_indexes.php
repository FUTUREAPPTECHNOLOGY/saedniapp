<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('user_subscription_id');
            $table->index('status');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('booking_id');
            $table->index('status');
        });

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('status');
            $table->index(['status', 'expires_at']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->index('manufacturer_origin_id');
            $table->index('car_brand_id');
            $table->index('car_model_id');
        });

        Schema::table('car_brands', function (Blueprint $table) {
            $table->index('manufacturer_origin_id');
        });

        Schema::table('car_models', function (Blueprint $table) {
            $table->index('car_brand_id');
        });

        Schema::table('covered_parts', function (Blueprint $table) {
            $table->index('subscription_plan_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['user_subscription_id']);
            $table->dropIndex(['status']);
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['booking_id']);
            $table->dropIndex(['status']);
        });

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['status', 'expires_at']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['manufacturer_origin_id']);
            $table->dropIndex(['car_brand_id']);
            $table->dropIndex(['car_model_id']);
        });

        Schema::table('car_brands', function (Blueprint $table) {
            $table->dropIndex(['manufacturer_origin_id']);
        });

        Schema::table('car_models', function (Blueprint $table) {
            $table->dropIndex(['car_brand_id']);
        });

        Schema::table('covered_parts', function (Blueprint $table) {
            $table->dropIndex(['subscription_plan_id']);
            $table->dropIndex(['is_active']);
        });
    }
};
