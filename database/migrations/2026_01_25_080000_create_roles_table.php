<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->bigIncrements('role_id');
                $table->string('role_name')->unique(); // e.g., 'Admin', 'Rider'
                $table->string('description')->nullable();
                $table->timestamps();
            });

            // Seed initial roles to ensure code relying on 'Rider' role works
            DB::table('roles')->insert([
                ['role_name' => 'Admin', 'created_at' => now(), 'updated_at' => now()],
                ['role_name' => 'Rider', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id')->nullable()->after('remember_token');
                // We add the column but maybe not the foreign key constraint immediately 
                // to avoid issues if existing data has invalid role_ids, 
                // but theoretically we should.
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_id');
            });
        }

        Schema::dropIfExists('roles');
    }
};
