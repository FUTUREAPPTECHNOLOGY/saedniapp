<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->date('original_scheduled_date')->nullable()->after('scheduled_time');
            $table->time('original_scheduled_time')->nullable()->after('original_scheduled_date');
            $table->string('original_time_period', 20)->nullable()->after('original_scheduled_time');
            $table->timestamp('rescheduled_at')->nullable()->after('cancelled_at');
            $table->unsignedTinyInteger('reschedule_count')->default(0)->after('rescheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'original_scheduled_date',
                'original_scheduled_time',
                'original_time_period',
                'rescheduled_at',
                'reschedule_count',
            ]);
        });
    }
};
