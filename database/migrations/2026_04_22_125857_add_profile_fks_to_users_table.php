<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('rider_id')->nullable()->after('system_user_id');
            $table->foreign('rider_id')->references('rider_id')->on('riders')->nullOnDelete();

            $table->unsignedBigInteger('station_staff_id')->nullable()->after('rider_id');
            $table->foreign('station_staff_id')->references('id')->on('station_staff')->nullOnDelete();
        });

        // Link existing rider users
        $riders = DB::table('riders')->get();
        foreach ($riders as $rider) {
            DB::table('users')
                ->where('user_id', $rider->user_id)
                ->update(['rider_id' => $rider->rider_id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['rider_id']);
            $table->dropForeign(['station_staff_id']);
            $table->dropColumn(['rider_id', 'station_staff_id']);
        });
    }
};
