<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->text('failure_reason')->nullable()->after('paid_at');
            $table->json('gateway_response')->nullable()->after('failure_reason');
            $table->timestamp('last_webhook_at')->nullable()->after('gateway_response');

            $table->index(['payable_type', 'payable_id', 'purpose'], 'payments_payable_purpose_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_payable_purpose_idx');
            $table->dropColumn(['failure_reason', 'gateway_response', 'last_webhook_at']);
        });
    }
};
