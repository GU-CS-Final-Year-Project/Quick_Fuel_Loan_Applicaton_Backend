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
        Schema::table('riders', function (Blueprint $table) {
            if (!Schema::hasColumn('riders', 'profile_image')) $table->string('profile_image')->nullable();
            if (!Schema::hasColumn('riders', 'id_photo')) $table->string('id_photo')->nullable();
            if (!Schema::hasColumn('riders', 'email')) $table->string('email')->nullable();
            if (!Schema::hasColumn('riders', 'date_of_birth')) $table->date('date_of_birth')->nullable();
            if (!Schema::hasColumn('riders', 'gender')) $table->enum('gender', ['male', 'female', 'other'])->nullable();
            if (!Schema::hasColumn('riders', 'vehicle_registration')) $table->string('vehicle_registration')->nullable();
            if (!Schema::hasColumn('riders', 'vehicle_type')) $table->string('vehicle_type')->nullable();
            if (!Schema::hasColumn('riders', 'vehicle_make')) $table->string('vehicle_make')->nullable();
            if (!Schema::hasColumn('riders', 'vehicle_model')) $table->string('vehicle_model')->nullable();
            if (!Schema::hasColumn('riders', 'license_number')) $table->string('license_number')->nullable();
            if (!Schema::hasColumn('riders', 'license_expiry')) $table->date('license_expiry')->nullable();
            if (!Schema::hasColumn('riders', 'rating')) $table->decimal('rating', 3, 2)->default(0);
            if (!Schema::hasColumn('riders', 'total_trips')) $table->integer('total_trips')->default(0);
            if (!Schema::hasColumn('riders', 'notes')) $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn([
                'profile_image',
                'id_photo',
                'email',
                'date_of_birth',
                'gender',
                'vehicle_registration',
                'vehicle_type',
                'vehicle_make',
                'vehicle_model',
                'license_number',
                'license_expiry',
                'rating',
                'total_trips',
                'notes',
            ]);
        });
    }
};
