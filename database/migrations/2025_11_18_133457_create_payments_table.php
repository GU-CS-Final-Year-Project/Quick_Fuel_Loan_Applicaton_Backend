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
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rider_id')->constrained('riders', 'rider_id')->onDelete('cascade');
                $table->foreignId('loan_id')->constrained('loans')->onDelete('cascade');
                $table->string('payment_reference')->unique(); // Auto-generated payment reference
                $table->enum('payment_method', ['mpesa', 'card', 'cash', 'bank_transfer'])->default('mpesa');
                $table->decimal('amount', 10, 2); // Amount paid
                $table->decimal('amount_applied', 10, 2)->default(0); // Amount applied to loan
                $table->date('payment_date');
                $table->time('payment_time')->nullable();
                $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded'])->default('pending');
                $table->string('transaction_id')->nullable(); // External payment gateway transaction ID
                $table->string('processed_by')->nullable(); // Who processed the payment
                $table->timestamp('processed_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('payment_details')->nullable(); // Store additional payment info like M-Pesa receipt number
                $table->timestamps();
    
                $table->index(['rider_id', 'payment_date']);
                $table->index(['loan_id', 'status']);
                $table->index('transaction_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
