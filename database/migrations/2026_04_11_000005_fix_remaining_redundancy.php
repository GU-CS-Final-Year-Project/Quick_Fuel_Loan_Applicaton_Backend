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
        // 1. loans — drop computed columns interest_amount & total_amount
        //    These are derived from amount × interest_rate so storing
        //    them risks stale data. Use model accessors instead.
        // -------------------------------------------------------
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['interest_amount', 'total_amount']);
        });

        // -------------------------------------------------------
        // 2. loan_disbursements — drop rider_id
        //    Already derivable via loan_id → loans.rider_id
        // -------------------------------------------------------
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->dropForeign(['rider_id']);
            $table->dropColumn('rider_id');
        });

        // -------------------------------------------------------
        // 3. payments — replace processed_by varchar with FK
        // -------------------------------------------------------
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('processed_by');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('processed_by_id')
                  ->nullable()
                  ->after('transaction_id')
                  ->constrained('users', 'user_id')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        // Restore payments.processed_by
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['processed_by_id']);
            $table->dropColumn('processed_by_id');
            $table->string('processed_by')->nullable();
        });

        // Restore loan_disbursements.rider_id
        Schema::table('loan_disbursements', function (Blueprint $table) {
            $table->foreignId('rider_id')
                  ->nullable()
                  ->constrained('riders', 'rider_id')
                  ->onDelete('cascade');
        });

        // Restore loans computed columns
        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('interest_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
        });
    }
};
