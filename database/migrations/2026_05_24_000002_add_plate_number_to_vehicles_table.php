<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('vehicles', 'plate_number')) {
            return;
        }

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('plate_number', 20)->nullable()->after('vin');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('vehicles', 'plate_number')) {
            return;
        }

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('plate_number');
        });
    }
};
