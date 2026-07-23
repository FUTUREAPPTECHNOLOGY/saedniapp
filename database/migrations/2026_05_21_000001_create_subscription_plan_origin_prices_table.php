<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_origin_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('manufacturer_origin_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'manufacturer_origin_id'], 'plan_origin_unique');
            $table->index(['manufacturer_origin_id', 'is_active'], 'origin_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_origin_prices');
    }
};
