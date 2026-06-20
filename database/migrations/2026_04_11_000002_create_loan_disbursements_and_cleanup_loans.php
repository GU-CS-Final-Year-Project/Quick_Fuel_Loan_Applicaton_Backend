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
        // 1. Create loan_disbursements table
        // -------------------------------------------------------
        Schema::create('loan_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->onDelete('cascade');
            $table->foreignId('rider_id')->constrained('riders', 'rider_id')->onDelete('cascade');
            $table->foreignId('station_id')->nullable()->constrained('fuel_stations')->onDelete('set null');
            $table->foreignId('disbursed_by')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->decimal('amount_disbursed', 10, 2);
            $table->enum('disbursement_type', ['cash', 'fuel', 'mpesa', 'bank_transfer'])->default('fuel');
            $table->text('notes')->nullable();
            $table->timestamp('disbursed_at')->useCurrent();
            $table->timestamps();

            $table->index(['loan_id', 'rider_id']);
        });

        // -------------------------------------------------------
        // 2. Migrate existing disbursement data from loans table
        //    into loan_disbursements before dropping the columns
        // -------------------------------------------------------
        DB::statement("
            INSERT INTO loan_disbursements (loan_id, rider_id, station_id, amount_disbursed, notes, disbursed_at, created_at, updated_at)
            SELECT
                id,
                rider_id,
                station_id,
                COALESCE(total_amount, amount),
                disbursed_by,
                COALESCE(disbursed_at, loan_date, created_at),
                NOW(),
                NOW()
            FROM loans
            WHERE disbursed_at IS NOT NULL OR loan_date IS NOT NULL
        ");

        // -------------------------------------------------------
        // 3. Drop redundant columns from loans table
        //    Keep: approved_by_id, approval_date (the FK-backed ones)
        //    Drop: approved_by (string), approved_at (duplicate),
        //          disbursed_by (string), disbursed_at (moved to disbursements)
        // -------------------------------------------------------
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['approved_by', 'approved_at', 'disbursed_by', 'disbursed_at']);
        });
    }

    public function down(): void
    {
        // Restore dropped columns
        Schema::table('loans', function (Blueprint $table) {
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('disbursed_by')->nullable();
            $table->timestamp('disbursed_at')->nullable();
        });

        Schema::dropIfExists('loan_disbursements');
    }
};
