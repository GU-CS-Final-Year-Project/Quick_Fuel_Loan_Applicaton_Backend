<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            // Clear any existing leader_id values (they referenced users, now invalid)
            \DB::table('stages')->update(['leader_id' => null]);

            // Drop old FK pointing to users.user_id
            $table->dropForeign(['leader_id']);

            // Add new FK pointing to riders.rider_id
            $table->foreign('leader_id')
                  ->references('rider_id')
                  ->on('riders')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            \DB::table('stages')->update(['leader_id' => null]);

            $table->dropForeign(['leader_id']);

            $table->foreign('leader_id')
                  ->references('user_id')
                  ->on('users')
                  ->nullOnDelete();
        });
    }
};
