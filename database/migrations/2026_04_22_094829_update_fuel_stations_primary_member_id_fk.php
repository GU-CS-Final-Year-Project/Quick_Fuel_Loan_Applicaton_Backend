<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            // Drop the old FK pointing to fuel_station_users.id
            $table->dropForeign(['primary_member_id']);

            // Add new FK pointing to users.user_id
            $table->foreign('primary_member_id')
                  ->references('user_id')
                  ->on('users')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropForeign(['primary_member_id']);

            $table->foreign('primary_member_id')
                  ->references('id')
                  ->on('fuel_station_users')
                  ->nullOnDelete();
        });
    }
};
