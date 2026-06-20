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
        // 1. users — drop role_id (no FK, duplicated by role_user pivot)
        //            drop updated_by (no FK, unused audit column)
        // -------------------------------------------------------
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role_id', 'updated_by']);
        });

        // -------------------------------------------------------
        // 2. fuel_stations — drop phone (duplicate of contact_phone)
        //                    standardize status to enum
        // -------------------------------------------------------
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropColumn('phone');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE fuel_stations ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE fuel_stations ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE fuel_stations ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE fuel_stations DROP CONSTRAINT IF EXISTS fuel_stations_status_check");
            DB::statement("ALTER TABLE fuel_stations ADD CONSTRAINT fuel_stations_status_check CHECK (status IN ('active','inactive','suspended'))");
        } else {
            DB::statement("
                ALTER TABLE fuel_stations
                MODIFY COLUMN status ENUM('active','inactive','suspended')
                NOT NULL DEFAULT 'active'
            ");
        }

        // -------------------------------------------------------
        // 3. payments — drop rider_id (derivable via loan.rider_id)
        //               drop payment_time (created_at covers this)
        // -------------------------------------------------------
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['rider_id']);
            $table->dropIndex('payments_rider_id_payment_date_index');
            $table->dropColumn(['rider_id', 'payment_time']);
        });

        // -------------------------------------------------------
        // 4. loans — drop fuel_details json
        //            (station_id FK + loan_disbursements cover this)
        // -------------------------------------------------------
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('fuel_details');
        });

        // -------------------------------------------------------
        // 5. messages — drop message_type (single-type, unused)
        //               standardize status to enum
        // -------------------------------------------------------
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('message_type');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE messages ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE messages ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE messages ALTER COLUMN status SET DEFAULT 'sent'");
            DB::statement("ALTER TABLE messages DROP CONSTRAINT IF EXISTS messages_status_check");
            DB::statement("ALTER TABLE messages ADD CONSTRAINT messages_status_check CHECK (status IN ('sent','delivered','read'))");
        } else {
            DB::statement("
                ALTER TABLE messages
                MODIFY COLUMN status ENUM('sent','delivered','read')
                NOT NULL DEFAULT 'sent'
            ");
        }

        // -------------------------------------------------------
        // 6. Standardize remaining varchar status columns to enum
        // -------------------------------------------------------

        // users
        DB::statement("UPDATE users SET status = LOWER(status)");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE users ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE users ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('active','inactive','suspended'))");
        } else {
            DB::statement("
                ALTER TABLE users
                MODIFY COLUMN status ENUM('active','inactive','suspended')
                NOT NULL DEFAULT 'active'
            ");
        }

        // riders — no status column (driven by users.status via relationship)

        // guarantors
        DB::statement("UPDATE guarantors SET status = LOWER(status)");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE guarantors ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE guarantors ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE guarantors ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE guarantors DROP CONSTRAINT IF EXISTS guarantors_status_check");
            DB::statement("ALTER TABLE guarantors ADD CONSTRAINT guarantors_status_check CHECK (status IN ('active','inactive'))");
        } else {
            DB::statement("
                ALTER TABLE guarantors
                MODIFY COLUMN status ENUM('active','inactive')
                NOT NULL DEFAULT 'active'
            ");
        }

        // stages
        DB::statement("UPDATE stages SET status = LOWER(status)");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE stages ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE stages ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE stages ALTER COLUMN status SET DEFAULT 'active'");
            DB::statement("ALTER TABLE stages DROP CONSTRAINT IF EXISTS stages_status_check");
            DB::statement("ALTER TABLE stages ADD CONSTRAINT stages_status_check CHECK (status IN ('active','inactive'))");
        } else {
            DB::statement("
                ALTER TABLE stages
                MODIFY COLUMN status ENUM('active','inactive')
                NOT NULL DEFAULT 'active'
            ");
        }
    }

    public function down(): void
    {
        // Restore users columns
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
        });

        // Restore fuel_stations
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->string('phone')->nullable();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE fuel_stations DROP CONSTRAINT IF EXISTS fuel_stations_status_check");
            DB::statement("ALTER TABLE fuel_stations ALTER COLUMN status TYPE VARCHAR(255)");
        } else {
            DB::statement("ALTER TABLE fuel_stations MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
        }

        // Restore payments
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('rider_id')->constrained('riders', 'rider_id')->onDelete('cascade');
            $table->time('payment_time')->nullable();
        });

        // Restore loans
        Schema::table('loans', function (Blueprint $table) {
            $table->json('fuel_details')->nullable();
        });

        // Restore messages
        Schema::table('messages', function (Blueprint $table) {
            $table->string('message_type')->default('text');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE messages DROP CONSTRAINT IF EXISTS messages_status_check");
            DB::statement("ALTER TABLE messages ALTER COLUMN status TYPE VARCHAR(255)");
            
            DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check");
            DB::statement("ALTER TABLE users ALTER COLUMN status TYPE VARCHAR(255)");
            
            DB::statement("ALTER TABLE guarantors DROP CONSTRAINT IF EXISTS guarantors_status_check");
            DB::statement("ALTER TABLE guarantors ALTER COLUMN status TYPE VARCHAR(255)");
            
            DB::statement("ALTER TABLE stages DROP CONSTRAINT IF EXISTS stages_status_check");
            DB::statement("ALTER TABLE stages ALTER COLUMN status TYPE VARCHAR(255)");
        } else {
            DB::statement("ALTER TABLE messages MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'sent'");
            DB::statement("ALTER TABLE users MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
            DB::statement("ALTER TABLE guarantors MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
            DB::statement("ALTER TABLE stages MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
        }
    }
};
