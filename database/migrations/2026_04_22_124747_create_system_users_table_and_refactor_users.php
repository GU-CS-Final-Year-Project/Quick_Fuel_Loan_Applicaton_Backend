<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Create system_users table ──────────────────────────────────────
        Schema::create('system_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone_number')->nullable();
            $table->string('national_id_number')->nullable();
            $table->string('profile_photo_url')->nullable();
            $table->string('national_id_photo_url')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('address')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->foreign('role_id')->references('role_id')->on('roles')->nullOnDelete();
            $table->date('registration_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // ── 2. Add FK columns to users ────────────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('system_user_id')->nullable()->after('user_id');
            $table->foreign('system_user_id')->references('id')->on('system_users')->nullOnDelete();
        });

        // ── 3. Migrate existing non-rider users into system_users ─────────────
        // Rider user_ids (3-7 based on current data — we detect by checking riders table)
        $riderUserIds = DB::table('riders')->pluck('user_id')->toArray();

        $systemUsers = DB::table('users')
            ->whereNotIn('user_id', $riderUserIds)
            ->get();

        foreach ($systemUsers as $u) {
            // Get role from role_user pivot
            $roleId = DB::table('role_user')->where('user_id', $u->user_id)->value('role_id');

            $systemUserId = DB::table('system_users')->insertGetId([
                'name'              => $u->name,
                'email'             => $u->email,
                'phone_number'      => $u->phone_number,
                'national_id_number'=> $u->national_id_number,
                'profile_photo_url' => $u->profile_photo_url ?? null,
                'role_id'           => $roleId,
                'registration_date' => $u->registration_date ? date('Y-m-d', strtotime($u->registration_date)) : null,
                'status'            => $u->status ?? 'active',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            // Link back
            DB::table('users')
                ->where('user_id', $u->user_id)
                ->update(['system_user_id' => $systemUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['system_user_id']);
            $table->dropColumn('system_user_id');
        });

        Schema::dropIfExists('system_users');
    }
};
