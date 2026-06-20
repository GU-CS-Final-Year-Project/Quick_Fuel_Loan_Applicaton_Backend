<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_status_check");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_status_check CHECK (status IN ('pending', 'approved', 'disbursed', 'fuelled', 'active', 'overdue', 'paid', 'defaulted', 'rejected'))");
        } else {
            DB::statement("ALTER TABLE loans MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'disbursed',
                'fuelled',
                'active',
                'overdue',
                'paid',
                'defaulted',
                'rejected'
            ) NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_status_check");
            DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_status_check CHECK (status IN ('pending', 'approved', 'active', 'overdue', 'paid', 'defaulted', 'rejected'))");
        } else {
            DB::statement("ALTER TABLE loans MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'active',
                'overdue',
                'paid',
                'defaulted',
                'rejected'
            ) NOT NULL DEFAULT 'pending'");
        }
    }
};
