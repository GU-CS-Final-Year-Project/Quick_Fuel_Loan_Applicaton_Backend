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
        if (Schema::hasTable('loans') && !Schema::hasColumn('loans', 'voucher_code')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->string('voucher_code')->nullable()->unique()->after('loan_number');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('voucher_code');
        });
    }
};
