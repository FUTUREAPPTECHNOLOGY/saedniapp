<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_rentals', function (Blueprint $table) {
            $table->foreignId('replacement_car_id')
                ->nullable()
                ->after('user_id')
                ->constrained('replacement_cars')
                ->nullOnDelete();
            $table->timestamp('delivered_at')->nullable()->after('started_at');
            $table->text('delivery_notes')->nullable()->after('total_amount');
            $table->text('return_notes')->nullable()->after('delivery_notes');
        });
    }

    public function down(): void
    {
        Schema::table('car_rentals', function (Blueprint $table) {
            $table->dropForeign(['replacement_car_id']);
            $table->dropColumn([
                'replacement_car_id',
                'delivered_at',
                'delivery_notes',
                'return_notes',
            ]);
        });
    }
};
