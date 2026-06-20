<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->string('full_name')->nullable()->after('user_id');
            $table->string('email')->nullable()->after('full_name');
            $table->string('phone_number')->nullable()->after('email');
            $table->string('national_id_number')->nullable()->after('phone_number');
            $table->string('national_id_photo_url')->nullable()->after('national_id_number');
            $table->string('profile_photo_url')->nullable()->after('national_id_photo_url');
        });

        // Migrate existing data from users table (name, email, phone still exist there)
        $riders = DB::table('riders')->get();
        foreach ($riders as $rider) {
            $user = DB::table('users')->where('user_id', $rider->user_id)->first();
            if ($user) {
                DB::table('riders')->where('rider_id', $rider->rider_id)->update([
                    'full_name'           => $user->name,
                    'email'               => $user->email,
                    'phone_number'        => $user->phone_number ?? null,
                    'national_id_number'  => $user->national_id_number ?? null,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn([
                'full_name', 'email', 'phone_number',
                'national_id_number', 'national_id_photo_url', 'profile_photo_url',
            ]);
        });
    }
};
