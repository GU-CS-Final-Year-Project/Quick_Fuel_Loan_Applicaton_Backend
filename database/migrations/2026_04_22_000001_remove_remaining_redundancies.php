<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove Remaining Redundancies
 *
 * This migration removes columns that are derivable through relationships,
 * reducing data duplication and preventing stale data issues.
 *
 * CHANGES:
 * 1. guarantors.rider_id → derivable via loan_id → loans.rider_id
 * 2. loan_disbursements.station_id → derivable via loan_id → loans.station_id
 * 3. payments.fuel_station_id → derivable via loan_id → loans.station_id
 * 4. fuel_station_users: Make duplicated columns nullable (for users without system accounts)
 *    and add computed accessors in model to prefer user table data when linked
 */
return new class extends Migration
{
    private function foreignKeyExists(string $table, string $constraint): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::select("
                SELECT COUNT(*) AS cnt
                FROM information_schema.table_constraints
                WHERE table_name = ?
                  AND constraint_name = ?
                  AND constraint_type = 'FOREIGN KEY'
            ", [$table, $constraint]);
        } else {
            $result = DB::select("
                SELECT COUNT(*) AS cnt
                FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND CONSTRAINT_NAME = ?
                  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ", [$table, $constraint]);
        }

        return (int) ($result[0]->cnt ?? 0) > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::select("
                SELECT COUNT(*) AS cnt
                FROM pg_indexes
                WHERE tablename = ?
                  AND indexname = ?
            ", [$table, $index]);
        } else {
            $result = DB::select("
                SELECT COUNT(*) AS cnt
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND INDEX_NAME = ?
            ", [$table, $index]);
        }

        return (int) ($result[0]->cnt ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    private function dropForeignIfExists(string $table, string $constraint): void
    {
        if ($this->foreignKeyExists($table, $constraint)) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT \"{$constraint}\"");
            } else {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
            }
        }
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("DROP INDEX \"{$index}\"");
            } else {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
            }
        }
    }

    public function up(): void
    {
        // -------------------------------------------------------
        // 1. guarantors — drop rider_id (derivable via loan.rider_id)
        // -------------------------------------------------------
        if ($this->columnExists('guarantors', 'rider_id')) {
            $this->dropForeignIfExists('guarantors', 'guarantors_rider_id_foreign');
            $this->dropIndexIfExists('guarantors', 'guarantors_rider_id_foreign');
            $this->dropIndexIfExists('guarantors', 'guarantors_rider_id_status_index');

            Schema::table('guarantors', function (Blueprint $table) {
                $table->dropColumn('rider_id');
            });
        }

        // -------------------------------------------------------
        // 2. loan_disbursements — drop station_id (derivable via loan.station_id)
        // -------------------------------------------------------
        if ($this->columnExists('loan_disbursements', 'station_id')) {
            $this->dropForeignIfExists('loan_disbursements', 'loan_disbursements_station_id_foreign');
            $this->dropIndexIfExists('loan_disbursements', 'loan_disbursements_station_id_foreign');

            Schema::table('loan_disbursements', function (Blueprint $table) {
                $table->dropColumn('station_id');
            });
        }

        // -------------------------------------------------------
        // 3. payments — drop fuel_station_id (derivable via loan.station_id)
        // -------------------------------------------------------
        if ($this->columnExists('payments', 'fuel_station_id')) {
            $this->dropForeignIfExists('payments', 'payments_fuel_station_id_foreign');
            $this->dropIndexIfExists('payments', 'payments_fuel_station_id_foreign');
            $this->dropIndexIfExists('payments', 'payments_fuel_station_id_status_payment_date_index');

            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('fuel_station_id');
            });
        }

        // -------------------------------------------------------
        // 4. Add index on guarantors.loan_id for efficient lookups
        //    (now that rider_id is gone, loan_id is the main FK)
        // -------------------------------------------------------
        if (!$this->indexExists('guarantors', 'guarantors_loan_id_status_index')) {
            Schema::table('guarantors', function (Blueprint $table) {
                $table->index(['loan_id', 'status'], 'guarantors_loan_id_status_index');
            });
        }
    }

    public function down(): void
    {
        // Restore guarantors.rider_id
        Schema::table('guarantors', function (Blueprint $table) {
            $table->unsignedBigInteger('rider_id')->nullable()->after('loan_id');
            $table->foreign('rider_id', 'guarantors_rider_id_foreign')
                  ->references('rider_id')
                  ->on('riders')
                  ->onDelete('set null');
            $table->index(['rider_id', 'status'], 'guarantors_rider_id_status_index');
        });

        // Backfill rider_id from loans
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE guarantors
                SET rider_id = l.rider_id
                FROM loans l
                WHERE l.id = guarantors.loan_id
            ");
        } else {
            DB::statement("
                UPDATE guarantors g
                JOIN loans l ON l.id = g.loan_id
                SET g.rider_id = l.rider_id
            ");
        }

        // Restore loan_disbursements.station_id
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->unsignedBigInteger('station_id')->nullable()->after('loan_id');
            $table->foreign('station_id', 'loan_disbursements_station_id_foreign')
                  ->references('id')
                  ->on('fuel_stations')
                  ->onDelete('set null');
        });

        // Backfill station_id from loans
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE loan_disbursements
                SET station_id = l.station_id
                FROM loans l
                WHERE l.id = loan_disbursements.loan_id
            ");
        } else {
            DB::statement("
                UPDATE loan_disbursements ld
                JOIN loans l ON l.id = ld.loan_id
                SET ld.station_id = l.station_id
            ");
        }

        // Restore payments.fuel_station_id
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('fuel_station_id')->nullable()->after('loan_id');
            $table->foreign('fuel_station_id', 'payments_fuel_station_id_foreign')
                  ->references('id')
                  ->on('fuel_stations')
                  ->onDelete('set null');
            $table->index(['fuel_station_id', 'status', 'payment_date'], 'payments_fuel_station_id_status_payment_date_index');
        });

        // Backfill fuel_station_id from loans
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                UPDATE payments
                SET fuel_station_id = l.station_id
                FROM loans l
                WHERE l.id = payments.loan_id
            ");
        } else {
            DB::statement("
                UPDATE payments p
                JOIN loans l ON l.id = p.loan_id
                SET p.fuel_station_id = l.station_id
            ");
        }

        // Drop the new index
        $this->dropIndexIfExists('guarantors', 'guarantors_loan_id_status_index');
    }
};
