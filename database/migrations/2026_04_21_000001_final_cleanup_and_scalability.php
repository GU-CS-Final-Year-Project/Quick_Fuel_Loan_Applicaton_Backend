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
        // 1. bike_assignments — add audit columns (missing)
        // -------------------------------------------------------
        Schema::table('bike_assignments', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('condition_in')
                  ->constrained('users', 'user_id')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->after('created_by')
                  ->constrained('users', 'user_id')->onDelete('set null');
        });

        // -------------------------------------------------------
        // 2. guarantors — add audit columns (missing)
        // -------------------------------------------------------
        Schema::table('guarantors', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('notes')
                  ->constrained('users', 'user_id')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->after('created_by')
                  ->constrained('users', 'user_id')->onDelete('set null');
        });

        // -------------------------------------------------------
        // 3. fuel_station_users — add audit columns + indexes
        // -------------------------------------------------------
        Schema::table('fuel_station_users', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('notes')
                  ->constrained('users', 'user_id')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->after('created_by')
                  ->constrained('users', 'user_id')->onDelete('set null');
        });

        // -------------------------------------------------------
        // 4. Missing indexes for performance
        // -------------------------------------------------------

        // messages — fast lookup by sender/receiver and status
        if (!$this->indexExists('messages', 'messages_sender_receiver_index')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->index(['sender_id', 'receiver_id'], 'messages_sender_receiver_index');
                $table->index('status', 'messages_status_index');
            });
        }

        // guarantors — fast lookup by loan
        if (!$this->indexExists('guarantors', 'guarantors_loan_id_status_index')) {
            Schema::table('guarantors', function (Blueprint $table) {
                $table->index(['loan_id', 'status'], 'guarantors_loan_id_status_index');
            });
        }

        // roles — fast lookup by name
        if (!$this->indexExists('roles', 'roles_role_name_index')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->index('role_name', 'roles_role_name_index');
            });
        }

        // loan_disbursements — fast lookup by disbursed_at
        if (!$this->indexExists('loan_disbursements', 'loan_disbursements_disbursed_at_index')) {
            Schema::table('loan_disbursements', function (Blueprint $table) {
                $table->index('disbursed_at', 'loan_disbursements_disbursed_at_index');
                $table->index(['loan_id', 'disbursed_at'], 'loan_disbursements_loan_date_index');
            });
        }
    }

    public function down(): void
    {
        // Remove indexes
        Schema::table('loan_disbursements', function (Blueprint $table) {
            try { $table->dropIndex('loan_disbursements_loan_date_index'); } catch (\Throwable) {}
            try { $table->dropIndex('loan_disbursements_disbursed_at_index'); } catch (\Throwable) {}
        });
        Schema::table('roles', function (Blueprint $table) {
            try { $table->dropIndex('roles_role_name_index'); } catch (\Throwable) {}
        });
        Schema::table('guarantors', function (Blueprint $table) {
            try { $table->dropIndex('guarantors_loan_id_status_index'); } catch (\Throwable) {}
        });
        Schema::table('messages', function (Blueprint $table) {
            try { $table->dropIndex('messages_status_index'); } catch (\Throwable) {}
            try { $table->dropIndex('messages_sender_receiver_index'); } catch (\Throwable) {}
        });

        // Remove audit columns
        foreach (['fuel_station_users', 'guarantors', 'bike_assignments'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                try { $t->dropForeign(['updated_by']); } catch (\Throwable) {}
                try { $t->dropForeign(['created_by']); } catch (\Throwable) {}
                try { $t->dropColumn(['created_by', 'updated_by']); } catch (\Throwable) {}
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::select("
                SELECT COUNT(*) as cnt FROM pg_indexes 
                WHERE tablename = ? AND indexname = ?
            ", [$table, $indexName]);
        } else {
            $result = DB::select("
                SELECT COUNT(*) as cnt FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
            ", [$table, $indexName]);
        }

        return (isset($result[0]->cnt) && $result[0]->cnt > 0);
    }
};
