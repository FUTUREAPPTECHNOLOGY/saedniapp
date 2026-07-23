<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow multiple vehicles per user & bind each subscription to a vehicle.
     */
    public function up(): void
    {
        // 1. Remove unique constraint on user_id in vehicles table
        //    MySQL requires dropping FK first since it depends on the unique index
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
        });

        // Re-add user_id as a regular (non-unique) foreign key
        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // 2. Add vehicle_id to user_subscriptions
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->foreignId('vehicle_id')
                  ->nullable()
                  ->after('user_id')
                  ->constrained()
                  ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unique('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
