<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('towing_requested')->default(false)->after('notes');
            $table->boolean('rental_car_requested')->default(false)->after('towing_requested');
            $table->text('pickup_location')->nullable()->after('rental_car_requested');
            $table->string('time_period', 10)->nullable()->after('scheduled_time');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['towing_requested', 'rental_car_requested', 'pickup_location', 'time_period']);
        });
    }
};
