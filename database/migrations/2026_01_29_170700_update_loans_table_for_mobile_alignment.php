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
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'purpose') && !Schema::hasColumn('loans', 'reason_for_loan')) {
                $table->renameColumn('purpose', 'reason_for_loan');
            }
            if (!Schema::hasColumn('loans', 'contract_photo_url')) {
                $table->string('contract_photo_url')->nullable()->after('reason_for_loan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'reason_for_loan')) {
                $table->renameColumn('reason_for_loan', 'purpose');
            }
            $table->dropColumn('contract_photo_url');
        });
    }
};
