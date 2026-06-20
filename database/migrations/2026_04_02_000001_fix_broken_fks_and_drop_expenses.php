<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Check whether a FK constraint already exists on a table/column.
     */
    private function fkExists(string $table, string $column): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::select("
                SELECT COUNT(*) as cnt
                FROM information_schema.table_constraints tc
                JOIN information_schema.key_column_usage kcu
                  ON tc.constraint_name = kcu.constraint_name
                  AND tc.table_schema = kcu.table_schema
                WHERE tc.constraint_type = 'FOREIGN KEY'
                  AND tc.table_name = ?
                  AND kcu.column_name = ?
            ", [$table, $column]);
        } else {
            $result = DB::select("
                SELECT COUNT(*) as cnt
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND COLUMN_NAME = ?
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ", [$table, $column]);
        }

        return (isset($result[0]->cnt) && $result[0]->cnt > 0);
    }

    /**
     * Safely drop a FK if it exists.
     */
    private function dropFkIfExists(string $table, string $fkName): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::select("
                SELECT COUNT(*) as cnt
                FROM information_schema.table_constraints
                WHERE table_name = ?
                  AND constraint_name = ?
                  AND constraint_type = 'FOREIGN KEY'
            ", [$table, $fkName]);

            if (isset($result[0]->cnt) && $result[0]->cnt > 0) {
                DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT \"{$fkName}\"");
            }
        } else {
            $result = DB::select("
                SELECT COUNT(*) as cnt
                FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND CONSTRAINT_NAME = ?
                  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ", [$table, $fkName]);

            if (isset($result[0]->cnt) && $result[0]->cnt > 0) {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fkName}`");
            }
        }
    }

    public function up(): void
    {
        // -------------------------------------------------------
        // 1. payments.loan_id → loans.id
        //    The original migration used constrained('loans') which
        //    targets loans.id — that is correct. We just ensure it exists.
        // -------------------------------------------------------
        if (Schema::hasColumn('payments', 'loan_id') && !$this->fkExists('payments', 'loan_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreign('loan_id')
                      ->references('id')
                      ->on('loans')
                      ->onDelete('cascade');
            });
        }

        // -------------------------------------------------------
        // 2. payments.fuel_station_id → fuel_stations.id (was missing)
        // -------------------------------------------------------
        if (Schema::hasColumn('payments', 'fuel_station_id') && !$this->fkExists('payments', 'fuel_station_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreign('fuel_station_id')
                      ->references('id')
                      ->on('fuel_stations')
                      ->onDelete('set null');
            });
        }

        // -------------------------------------------------------
        // 3. guarantors.loan_id → loans.id
        // -------------------------------------------------------
        if (Schema::hasColumn('guarantors', 'loan_id') && !$this->fkExists('guarantors', 'loan_id')) {
            Schema::table('guarantors', function (Blueprint $table) {
                $table->foreign('loan_id')
                      ->references('id')
                      ->on('loans')
                      ->onDelete('cascade');
            });
        }

        // -------------------------------------------------------
        // 4. loans.guarantor_id → guarantors.id (was missing)
        // -------------------------------------------------------
        if (Schema::hasColumn('loans', 'guarantor_id') && !$this->fkExists('loans', 'guarantor_id')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->foreign('guarantor_id')
                      ->references('id')
                      ->on('guarantors')
                      ->onDelete('set null');
            });
        }

        // -------------------------------------------------------
        // 5. Drop expenses table (feature removed)
        // -------------------------------------------------------
        Schema::dropIfExists('expenses');
    }

    public function down(): void
    {
        // Remove added FKs
        $this->dropFkIfExists('loans', 'loans_guarantor_id_foreign');
        $this->dropFkIfExists('guarantors', 'guarantors_loan_id_foreign');
        $this->dropFkIfExists('payments', 'payments_fuel_station_id_foreign');
        $this->dropFkIfExists('payments', 'payments_loan_id_foreign');

        // Restore expenses table
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number')->unique();
            $table->enum('category', ['fuel', 'salaries', 'maintenance', 'marketing', 'rent', 'utilities', 'other']);
            $table->decimal('amount', 10, 2);
            $table->date('expense_date');
            $table->text('description')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('paid_to')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'mpesa', 'card'])->default('cash');
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users', 'user_id');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'user_id');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }
};
