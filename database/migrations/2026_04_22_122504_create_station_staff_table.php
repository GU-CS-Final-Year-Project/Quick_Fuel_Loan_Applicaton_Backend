<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('station_staff', function (Blueprint $table) {
            $table->id();

            // Which station they belong to
            $table->foreignId('fuel_station_id')
                  ->constrained('fuel_stations')
                  ->cascadeOnDelete();

            // Role/position at the station
            $table->unsignedBigInteger('role_id')->nullable();
            $table->foreign('role_id')->references('role_id')->on('roles')->nullOnDelete();

            // Station manager (another staff member who manages this person)
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->foreign('manager_id')->references('id')->on('station_staff')->nullOnDelete();

            // Personal details
            $table->string('full_name');
            $table->string('phone_number')->nullable();
            $table->string('email')->nullable();
            $table->string('national_id_number')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('address')->nullable();

            // Photos
            $table->string('profile_photo_url')->nullable();
            $table->string('national_id_photo_url')->nullable();

            // Employment
            $table->date('registration_date')->nullable();
            $table->date('left_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('station_staff');
    }
};
