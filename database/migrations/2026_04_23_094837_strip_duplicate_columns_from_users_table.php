<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // These columns are duplicates — personal data lives in
            // system_users, riders, or station_staff tables.
            // email and name stay because Fortify/auth requires them.
            $table->dropColumn([
                'phone_number',
                'national_id_number',
                'national_id_photo_url',
                'profile_photo_url',
                'registration_date',
                'resignation_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number')->nullable()->after('email');
            $table->string('national_id_number')->nullable();
            $table->string('national_id_photo_url')->nullable();
            $table->string('profile_photo_url')->nullable();
            $table->timestamp('registration_date')->nullable();
            $table->timestamp('resignation_date')->nullable();
        });
    }
};
