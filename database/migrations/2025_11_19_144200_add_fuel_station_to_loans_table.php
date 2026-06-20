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
        if (Schema::hasTable('loans') && !Schema::hasColumn('loans', 'fuel_station_id')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->foreignId('fuel_station_id')->nullable()->after('rider_id')->constrained('fuel_stations');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['fuel_station_id']);
            $table->dropColumn('fuel_station_id');
        });
    }
};
