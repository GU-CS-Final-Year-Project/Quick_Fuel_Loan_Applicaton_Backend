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
        if (!Schema::hasTable('fuel_stations')) {
            Schema::create('fuel_stations', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('location');
                $table->string('contact_person')->nullable();
                $table->string('contact_title')->nullable();
                $table->string('contact_phone')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('fuel_type')->default('Both');
                $table->decimal('latitude', 10, 8)->nullable();
                $table->decimal('longitude', 11, 8)->nullable();
                $table->decimal('fuel_price', 10, 2)->default(0);
                $table->decimal('commission_rate', 5, 2)->default(0);
                $table->string('status')->default('Active');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fuel_stations');
    }
};
