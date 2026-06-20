<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalize existing values to lowercase before converting to enum
        DB::statement("UPDATE bikes SET status = LOWER(status)");
        DB::statement("UPDATE bike_assignments SET status = LOWER(status)");

        if (DB::getDriverName() === 'pgsql') {
            // bikes.status
            DB::statement("ALTER TABLE bikes ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE bikes ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE bikes ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE bikes DROP CONSTRAINT IF EXISTS bikes_status_check");
            DB::statement("ALTER TABLE bikes ADD CONSTRAINT bikes_status_check CHECK (status IN ('active','inactive','under_maintenance','retired'))");

            // bike_assignments.status
            DB::statement("ALTER TABLE bike_assignments ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE bike_assignments ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE bike_assignments ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE bike_assignments DROP CONSTRAINT IF EXISTS bike_assignments_status_check");
            DB::statement("ALTER TABLE bike_assignments ADD CONSTRAINT bike_assignments_status_check CHECK (status IN ('active','returned','lost','damaged'))");
        } else {
            // bikes.status → enum
            DB::statement("
                ALTER TABLE bikes
                MODIFY COLUMN status ENUM('active','inactive','under_maintenance','retired')
                NOT NULL DEFAULT 'active'
            ");

            // bike_assignments.status → enum
            DB::statement("
                ALTER TABLE bike_assignments
                MODIFY COLUMN status ENUM('active','returned','lost','damaged')
                NOT NULL DEFAULT 'active'
            ");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE bikes DROP CONSTRAINT IF EXISTS bikes_status_check");
            DB::statement("ALTER TABLE bikes ALTER COLUMN status TYPE VARCHAR(255)");
            
            DB::statement("ALTER TABLE bike_assignments DROP CONSTRAINT IF EXISTS bike_assignments_status_check");
            DB::statement("ALTER TABLE bike_assignments ALTER COLUMN status TYPE VARCHAR(255)");
        } else {
            DB::statement("ALTER TABLE bikes MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
            DB::statement("ALTER TABLE bike_assignments MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
        }
    }
};
