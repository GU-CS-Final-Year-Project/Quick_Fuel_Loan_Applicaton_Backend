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
        Schema::table('fuel_stations', function (Blueprint $table) {
            // Add missing columns only if they don't exist
            if (!Schema::hasColumn('fuel_stations', 'fuel_type')) {
                $table->string('fuel_type', 20)->default('Both')->after('location');
            }
            
            if (!Schema::hasColumn('fuel_stations', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('location');
            }
            
            if (!Schema::hasColumn('fuel_stations', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
            
            if (!Schema::hasColumn('fuel_stations', 'contact_title')) {
                $table->string('contact_title', 50)->nullable()->after('contact_person');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropColumn(['fuel_type', 'latitude', 'longitude', 'contact_title']);
        });
    }
};
