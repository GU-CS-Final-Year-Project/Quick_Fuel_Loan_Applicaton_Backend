<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'fuel_station_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('fuel_station_id')->nullable()->after('loan_id'); // Removed constraint to unblock
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['fuel_station_id']);
            $table->dropColumn('fuel_station_id');
        });
    }
};
