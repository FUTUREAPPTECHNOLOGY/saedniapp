<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('replacement_cars', function (Blueprint $table): void {
            $table->foreignId('car_brand_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('car_model_id')
                ->nullable()
                ->after('car_brand_id')
                ->constrained('car_models')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('replacement_cars', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('car_model_id');
            $table->dropConstrainedForeignId('car_brand_id');
        });
    }
};
