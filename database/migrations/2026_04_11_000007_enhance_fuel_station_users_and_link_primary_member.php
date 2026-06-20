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
        // 1. Add contact columns to fuel_station_users
        //    These belong to the person, not the building
        // -------------------------------------------------------
        Schema::table('fuel_station_users', function (Blueprint $table) {
            $table->string('full_name')->nullable()->after('fuel_station_id');
            $table->string('contact_title')->nullable()->after('full_name');   // Mr, Mrs, Dr etc
            $table->string('phone_number')->nullable()->after('contact_title');
            $table->string('email')->nullable()->after('phone_number');
            $table->string('national_id_number')->nullable()->after('email');
            $table->string('profile_photo_url')->nullable()->after('national_id_number');
            $table->boolean('is_primary_contact')->default(false)->after('profile_photo_url'); // marks the main contact for the station
        });

        // -------------------------------------------------------
        // 2. Migrate existing contact data from fuel_stations
        //    into fuel_station_users as a placeholder row
        //    (only if contact_person is set)
        // -------------------------------------------------------
        $stations = DB::table('fuel_stations')
            ->whereNotNull('contact_person')
            ->get();

        foreach ($stations as $station) {
            // Create a placeholder user for the existing contact
            // We insert into fuel_station_users directly since no user account exists yet
            // These will need to be linked to real users later
            DB::table('fuel_station_users')->updateOrInsert(
                ['fuel_station_id' => $station->id, 'user_id' => 1], // temp user_id=1 (admin)
                [
                    'full_name'          => $station->contact_person,
                    'contact_title'      => $station->contact_title,
                    'phone_number'       => $station->contact_phone,
                    'email'              => $station->email,
                    'is_primary_contact' => true,
                    'status'             => 'active',
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]
            );
        }

        // -------------------------------------------------------
        // 3. Add primary_member_id FK to fuel_stations
        //    Points to the main contact person at the station
        // -------------------------------------------------------
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->foreignId('primary_member_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('fuel_station_users')
                  ->onDelete('set null');
        });

        // Set primary_member_id for stations that had contact data
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE fuel_stations
                SET primary_member_id = fsu.id
                FROM fuel_station_users fsu
                WHERE fsu.fuel_station_id = fuel_stations.id
                  AND fsu.is_primary_contact = true
            ");
        } else {
            DB::statement("
                UPDATE fuel_stations fs
                JOIN fuel_station_users fsu
                    ON fsu.fuel_station_id = fs.id
                   AND fsu.is_primary_contact = 1
                SET fs.primary_member_id = fsu.id
            ");
        }

        // -------------------------------------------------------
        // 4. Drop old contact columns from fuel_stations
        //    They now live on fuel_station_users
        // -------------------------------------------------------
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropColumn(['contact_person', 'contact_title', 'contact_phone', 'email']);
        });
    }

    public function down(): void
    {
        // Restore contact columns on fuel_stations
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->string('contact_person')->nullable();
            $table->string('contact_title')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('email')->nullable();
        });

        // Drop primary_member_id FK
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropForeign(['primary_member_id']);
            $table->dropColumn('primary_member_id');
        });

        // Drop added columns from fuel_station_users
        Schema::table('fuel_station_users', function (Blueprint $table) {
            $table->dropColumn([
                'full_name', 'contact_title', 'phone_number',
                'email', 'national_id_number', 'profile_photo_url', 'is_primary_contact',
            ]);
        });
    }
};
