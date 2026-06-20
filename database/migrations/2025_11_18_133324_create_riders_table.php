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
        if (!Schema::hasTable('riders')) {
            Schema::create('riders', function (Blueprint $table) {
                $table->id('rider_id');
                $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
                $table->string('first_name');
                $table->string('last_name');
                $table->string('email')->nullable();
                $table->string('phone_number')->unique();
                $table->string('national_id_number')->unique();
                $table->string('license_number')->nullable();
                $table->string('residence')->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_phone')->nullable();
                $table->foreignId('stage_id')->nullable()->constrained('stages', 'stage_id')->onDelete('set null');
                $table->decimal('credit_limit', 10, 2)->default(0);
                $table->decimal('current_balance', 10, 2)->default(0);
                $table->string('status')->default('Active');
                $table->json('preferences')->nullable();
                $table->timestamp('last_loan_date')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riders');
    }
};
