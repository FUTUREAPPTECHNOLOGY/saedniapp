<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->string('activation_type', 20)->default('delayed')->after('status');
            $table->boolean('inspection_fee_paid')->default(false)->after('total_price');
            $table->timestamp('inspection_completed_at')->nullable()->after('inspection_fee_paid');
            $table->unsignedTinyInteger('towing_uses_remaining')->default(0)->after('includes_rental_car');
        });
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['activation_type', 'inspection_fee_paid', 'inspection_completed_at', 'towing_uses_remaining']);
        });
    }
};
