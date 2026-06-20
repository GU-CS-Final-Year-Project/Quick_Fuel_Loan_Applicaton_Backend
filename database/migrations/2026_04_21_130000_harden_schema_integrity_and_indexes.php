<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    private function duplicateCount(string $table, array $columns): int
    {
        if (DB::getDriverName() === 'pgsql') {
            $groupBy = implode(', ', array_map(fn ($column) => "\"{$column}\"", $columns));
            $where = implode(' AND ', array_map(fn ($column) => "\"{$column}\" IS NOT NULL", $columns));
            $tableEscaped = "\"{$table}\"";
        } else {
            $groupBy = implode(', ', array_map(fn ($column) => "`{$column}`", $columns));
            $where = implode(' AND ', array_map(fn ($column) => "`{$column}` IS NOT NULL", $columns));
            $tableEscaped = "`{$table}`";
        }

        $sql = "
            SELECT COUNT(*) AS cnt
            FROM (
                SELECT {$groupBy}
                FROM {$tableEscaped}
                WHERE {$where}
                GROUP BY {$groupBy}
                HAVING COUNT(*) > 1
            ) duplicates
        ";

        $result = DB::select($sql);

        return (int) ($result[0]->cnt ?? 0);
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

    private function addIndexIfMissing(string $table, string $index, array $columns): void
    {
        if (! $this->indexExists($table, $index)) {
            Schema::table($table, function (Blueprint $table) use ($index, $columns) {
                $table->index($columns, $index);
            });
        }
    }

    public function up(): void
    {
        // Enforce one rider profile per user without leaving behind duplicate indexes.
        if (
            Schema::hasColumn('riders', 'user_id')
            && ! $this->indexExists('riders', 'riders_user_id_unique')
            && $this->duplicateCount('riders', ['user_id']) === 0
        ) {
            $this->dropForeignIfExists('riders', 'riders_user_id_foreign');
            $this->dropIndexIfExists('riders', 'riders_user_id_foreign');

            Schema::table('riders', function (Blueprint $table) {
                $table->unique('user_id', 'riders_user_id_unique');
                $table->foreign('user_id', 'riders_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }

        // Harden role assignments and replace redundant single-column FK indexes with composite ones.
        if (
            Schema::hasTable('role_user')
            && ! $this->indexExists('role_user', 'role_user_user_id_role_id_unique')
            && $this->duplicateCount('role_user', ['user_id', 'role_id']) === 0
        ) {
            $this->dropForeignIfExists('role_user', 'role_user_user_id_foreign');
            $this->dropForeignIfExists('role_user', 'role_user_role_id_foreign');
            $this->dropIndexIfExists('role_user', 'role_user_user_id_foreign');
            $this->dropIndexIfExists('role_user', 'role_user_role_id_foreign');

            Schema::table('role_user', function (Blueprint $table) {
                $table->unique(['user_id', 'role_id'], 'role_user_user_id_role_id_unique');
                $table->index(['role_id', 'user_id'], 'role_user_role_id_user_id_index');

                $table->foreign('user_id', 'role_user_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();

                $table->foreign('role_id', 'role_user_role_id_foreign')
                    ->references('role_id')
                    ->on('roles')
                    ->cascadeOnDelete();
            });
        }

        $this->addIndexIfMissing('users', 'users_status_registration_date_index', ['status', 'registration_date']);

        $this->addIndexIfMissing('riders', 'riders_stage_id_created_at_index', ['stage_id', 'created_at']);
        $this->addIndexIfMissing('riders', 'riders_current_balance_index', ['current_balance']);

        $this->addIndexIfMissing('loans', 'loans_status_created_at_index', ['status', 'created_at']);
        $this->addIndexIfMissing('loans', 'loans_station_id_status_created_at_index', ['station_id', 'status', 'created_at']);
        $this->addIndexIfMissing('loans', 'loans_fuel_station_user_id_status_created_at_index', ['fuel_station_user_id', 'status', 'created_at']);
        $this->addIndexIfMissing('loans', 'loans_loan_date_status_index', ['loan_date', 'status']);

        $this->addIndexIfMissing('payments', 'payments_status_payment_date_index', ['status', 'payment_date']);
        $this->addIndexIfMissing('payments', 'payments_fuel_station_id_status_payment_date_index', ['fuel_station_id', 'status', 'payment_date']);
        $this->addIndexIfMissing('payments', 'payments_processed_by_id_status_index', ['processed_by_id', 'status']);

        $this->addIndexIfMissing('bikes', 'bikes_status_created_at_index', ['status', 'created_at']);

        $this->addIndexIfMissing('bike_assignments', 'bike_assignments_rider_id_status_assigned_at_index', ['rider_id', 'status', 'assigned_at']);
        $this->addIndexIfMissing('bike_assignments', 'bike_assignments_bike_id_status_assigned_at_index', ['bike_id', 'status', 'assigned_at']);

        $this->addIndexIfMissing('fuel_stations', 'fuel_stations_status_created_at_index', ['status', 'created_at']);
        $this->addIndexIfMissing('fuel_stations', 'fuel_stations_fuel_type_id_status_index', ['fuel_type_id', 'status']);

        $this->addIndexIfMissing('fuel_station_users', 'fuel_station_users_fuel_station_id_status_primary_contact_index', ['fuel_station_id', 'status', 'is_primary_contact']);
        $this->addIndexIfMissing('fuel_station_users', 'fuel_station_users_user_id_status_index', ['user_id', 'status']);

        $this->addIndexIfMissing('guarantors', 'guarantors_rider_id_status_index', ['rider_id', 'status']);

        $this->addIndexIfMissing('stages', 'stages_status_stage_name_index', ['status', 'stage_name']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('stages', 'stages_status_stage_name_index');

        $this->dropIndexIfExists('guarantors', 'guarantors_rider_id_status_index');

        $this->dropIndexIfExists('fuel_station_users', 'fuel_station_users_user_id_status_index');
        $this->dropIndexIfExists('fuel_station_users', 'fuel_station_users_fuel_station_id_status_primary_contact_index');

        $this->dropIndexIfExists('fuel_stations', 'fuel_stations_fuel_type_id_status_index');
        $this->dropIndexIfExists('fuel_stations', 'fuel_stations_status_created_at_index');

        $this->dropIndexIfExists('bike_assignments', 'bike_assignments_bike_id_status_assigned_at_index');
        $this->dropIndexIfExists('bike_assignments', 'bike_assignments_rider_id_status_assigned_at_index');

        $this->dropIndexIfExists('bikes', 'bikes_status_created_at_index');

        $this->dropIndexIfExists('payments', 'payments_processed_by_id_status_index');
        $this->dropIndexIfExists('payments', 'payments_fuel_station_id_status_payment_date_index');
        $this->dropIndexIfExists('payments', 'payments_status_payment_date_index');

        $this->dropIndexIfExists('loans', 'loans_loan_date_status_index');
        $this->dropIndexIfExists('loans', 'loans_fuel_station_user_id_status_created_at_index');
        $this->dropIndexIfExists('loans', 'loans_station_id_status_created_at_index');
        $this->dropIndexIfExists('loans', 'loans_status_created_at_index');

        $this->dropIndexIfExists('riders', 'riders_current_balance_index');
        $this->dropIndexIfExists('riders', 'riders_stage_id_created_at_index');

        $this->dropIndexIfExists('users', 'users_status_registration_date_index');

        if ($this->indexExists('role_user', 'role_user_user_id_role_id_unique')) {
            $this->dropForeignIfExists('role_user', 'role_user_user_id_foreign');
            $this->dropForeignIfExists('role_user', 'role_user_role_id_foreign');
            $this->dropIndexIfExists('role_user', 'role_user_role_id_user_id_index');
            $this->dropIndexIfExists('role_user', 'role_user_user_id_role_id_unique');

            Schema::table('role_user', function (Blueprint $table) {
                $table->index('user_id', 'role_user_user_id_foreign');
                $table->index('role_id', 'role_user_role_id_foreign');

                $table->foreign('user_id', 'role_user_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();

                $table->foreign('role_id', 'role_user_role_id_foreign')
                    ->references('role_id')
                    ->on('roles')
                    ->cascadeOnDelete();
            });
        }

        if ($this->indexExists('riders', 'riders_user_id_unique')) {
            $this->dropForeignIfExists('riders', 'riders_user_id_foreign');
            $this->dropIndexIfExists('riders', 'riders_user_id_unique');

            Schema::table('riders', function (Blueprint $table) {
                $table->index('user_id', 'riders_user_id_foreign');
                $table->foreign('user_id', 'riders_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }
    }
};
