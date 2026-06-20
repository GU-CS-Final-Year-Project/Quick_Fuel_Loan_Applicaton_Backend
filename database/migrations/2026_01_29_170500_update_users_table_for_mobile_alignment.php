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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number')->nullable()->unique()->after('email');
            }
            if (!Schema::hasColumn('users', 'national_id_number')) {
                $table->string('national_id_number')->nullable()->unique()->after('phone_number');
            }
            if (!Schema::hasColumn('users', 'national_id_photo_url')) {
                $table->string('national_id_photo_url')->nullable()->after('national_id_number');
            }
            if (!Schema::hasColumn('users', 'profile_photo_url')) {
                $table->string('profile_photo_url')->nullable()->after('national_id_photo_url');
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('Active')->after('profile_photo_url');
            }
            if (!Schema::hasColumn('users', 'registration_date')) {
                $table->timestamp('registration_date')->useCurrent()->after('status');
            }
            if (!Schema::hasColumn('users', 'resignation_date')) {
                $table->timestamp('resignation_date')->nullable()->after('registration_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone_number',
                'national_id_number',
                'national_id_photo_url',
                'profile_photo_url',
                'status',
                'registration_date',
                'resignation_date',
            ]);
        });
    }
};
