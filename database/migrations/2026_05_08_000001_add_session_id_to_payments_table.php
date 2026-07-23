<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('invoice_id')->nullable()->change();
            $table->string('payment_url', 500)->nullable()->change();
            $table->string('session_id')->nullable()->after('invoice_id');
            $table->string('customer_reference')->nullable()->after('session_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['session_id', 'customer_reference']);
            $table->string('invoice_id')->nullable(false)->change();
            $table->string('payment_url', 500)->nullable()->change();
        });
    }
};
