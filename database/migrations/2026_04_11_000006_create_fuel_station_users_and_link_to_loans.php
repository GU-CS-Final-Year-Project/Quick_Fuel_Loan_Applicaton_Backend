<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -------------------------------------------------------
        // 1. fuel_station_users — members who work at a fuel station
        //    Linked to users table (they are system users too)
        //    Linked to fuel_stations (which station they belong to)
        // -------------------------------------------------------
        Schema::create('fuel_station_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users', 'user_id')
                  ->onDelete('cascade');
            $table->foreignId('fuel_station_id')
                  ->constrained('fuel_stations')
                  ->onDelete('cascade');
            $table->string('position')->nullable();   // e.g. Manager, Attendant, Cashier
            $table->date('joined_date')->nullable();
            $table->date('left_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            // A user can only have one active record per station
            $table->unique(['user_id', 'fuel_station_id']);
        });

        // -------------------------------------------------------
        // 2. Seed FuelStationMember role
        // -------------------------------------------------------
        DB::table('roles')->insert([
            'role_name'   => 'FuelStationMember',
            'description' => 'Staff member working at a fuel station',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // -------------------------------------------------------
        // 3. Link loans to the fuel station user who issued the loan
        // -------------------------------------------------------
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('fuel_station_user_id')
                  ->nullable()
                  ->after('station_id')
                  ->constrained('fuel_station_users')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['fuel_station_user_id']);
            $table->dropColumn('fuel_station_user_id');
        });

        DB::table('roles')->where('role_name', 'FuelStationMember')->delete();

        Schema::dropIfExists('fuel_station_users');
    }
};
