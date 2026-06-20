<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'approved_by_id')) {
                $table->foreignId('approved_by_id')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            }
            if (!Schema::hasColumn('loans', 'approval_date')) {
                $table->timestamp('approval_date')->nullable();
            }
            if (Schema::hasColumn('loans', 'fuel_station_id') && !Schema::hasColumn('loans', 'station_id')) {
                $table->renameColumn('fuel_station_id', 'station_id');
            }
            if (Schema::hasColumn('loans', 'principal_amount') && !Schema::hasColumn('loans', 'amount')) {
                $table->renameColumn('principal_amount', 'amount');
            }
            if (Schema::hasColumn('loans', 'remaining_balance') && !Schema::hasColumn('loans', 'outstanding_balance')) {
                $table->renameColumn('remaining_balance', 'outstanding_balance');
            }
        });

        DB::statement("UPDATE loans SET status = LOWER(status)");

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_status_check");
            DB::statement("ALTER TABLE loans ALTER COLUMN status TYPE TEXT USING status::TEXT");
            DB::statement("ALTER TABLE loans ALTER COLUMN status SET NOT NULL");
            DB::statement("ALTER TABLE loans ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_status_check CHECK (status IN ('pending','approved','active','overdue','paid','defaulted','rejected'))");
        } else {
            DB::statement("ALTER TABLE loans MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'approved_by_id')) {
                try { $table->dropForeign(['approved_by_id']); } catch (\Exception $e) {}
                $table->dropColumn('approved_by_id');
            }
            if (Schema::hasColumn('loans', 'approval_date')) {
                $table->dropColumn('approval_date');
            }
        });
    }
};
