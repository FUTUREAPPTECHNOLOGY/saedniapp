<?php

use App\Enums\ReplacementCarStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacement_cars', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name');
            $table->string('model_name');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate_number', 50)->unique();
            $table->string('vin', 50)->nullable()->unique();
            $table->string('color', 50)->nullable();
            $table->decimal('daily_rate', 10, 2)->nullable();
            $table->string('status', 20)->default(ReplacementCarStatus::AVAILABLE->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_cars');
    }
};
