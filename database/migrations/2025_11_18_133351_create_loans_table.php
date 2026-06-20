<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rider_id')->constrained('riders', 'rider_id')->onDelete('cascade');
                $table->string('loan_number')->unique(); // Auto-generated loan reference
                $table->enum('loan_type', ['fuel', 'maintenance', 'emergency'])->default('fuel');
                $table->decimal('principal_amount', 10, 2); // Original loan amount
                $table->decimal('interest_rate', 5, 2); // Interest rate percentage (e.g., 10.00 for 10%)
                $table->decimal('interest_amount', 10, 2)->default(0); // Calculated interest
                $table->decimal('total_amount', 10, 2)->default(0); // Principal + Interest
                $table->decimal('amount_paid', 10, 2)->default(0); // Amount paid so far
                $table->decimal('remaining_balance', 10, 2)->default(0); // Amount still owed
                $table->date('loan_date')->nullable(); // Date loan was disbursed
                $table->date('due_date')->nullable(); // Date payment is due (usually same day evening)
                $table->enum('status', ['pending', 'approved', 'active', 'overdue', 'paid', 'defaulted'])->default('pending');
                $table->text('purpose')->nullable(); // What the loan is for (e.g., "Fuel for morning rides")
                $table->string('approved_by')->nullable(); // Admin who approved the loan
                $table->timestamp('approved_at')->nullable();
                $table->string('disbursed_by')->nullable(); // Who disbursed the loan
                $table->timestamp('disbursed_at')->nullable();
                $table->text('notes')->nullable(); // Additional notes
                $table->json('fuel_details')->nullable(); // Store fuel station, liters, etc.
                $table->timestamps();
    
                $table->index(['rider_id', 'status']);
                $table->index(['due_date', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
