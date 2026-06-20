<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add momo_number to fuel_stations for station payouts
        Schema::table('fuel_stations', function (Blueprint $table) {
            if (!Schema::hasColumn('fuel_stations', 'momo_number')) {
                $table->string('momo_number', 20)->nullable()->after('notes')
                    ->comment('Mobile money number for paying the station');
            }
            if (!Schema::hasColumn('fuel_stations', 'momo_provider')) {
                $table->string('momo_provider', 20)->nullable()->after('momo_number')
                    ->comment('mtn or airtel');
            }
        });

        // Add payment_type to payments to distinguish rider repayments from station payouts
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'payment_type')) {
                $table->string('payment_type', 30)->default('rider_repayment')->after('notes')
                    ->comment('rider_repayment | station_payout');
            }
            if (!Schema::hasColumn('payments', 'station_id')) {
                $table->unsignedBigInteger('station_id')->nullable()->after('payment_type');
                $table->foreign('station_id')->references('id')->on('fuel_stations')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'station_paid_at')) {
                $table->timestamp('station_paid_at')->nullable()->after('station_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fuel_stations', function (Blueprint $table) {
            $table->dropColumn(['momo_number', 'momo_provider']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn(['payment_type', 'station_id', 'station_paid_at']);
        });
    }
};
