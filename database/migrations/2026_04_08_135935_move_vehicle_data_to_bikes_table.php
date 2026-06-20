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
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn([
                'vehicle_registration',
                'vehicle_type',
                'vehicle_make',
                'vehicle_model',
            ]);
        });

        Schema::table('bikes', function (Blueprint $table) {
            $table->string('type')->nullable()->after('model');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bikes', function (Blueprint $table) {
            $table->dropColumn('type');
        });

        Schema::table('riders', function (Blueprint $table) {
            $table->string('vehicle_registration')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('vehicle_make')->nullable();
            $table->string('vehicle_model')->nullable();
        });
    }
};
