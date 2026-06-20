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
        Schema::table('guarantors', function (Blueprint $table) {
            if (Schema::hasColumn('guarantors', 'phone') && !Schema::hasColumn('guarantors', 'phone_number')) {
                $table->renameColumn('phone', 'phone_number');
            }
            if (Schema::hasColumn('guarantors', 'id_number') && !Schema::hasColumn('guarantors', 'national_id_number')) {
                $table->renameColumn('id_number', 'national_id_number');
            }
            if (!Schema::hasColumn('guarantors', 'email')) {
                $table->string('email')->nullable()->after('national_id_number');
            }
            if (!Schema::hasColumn('guarantors', 'status')) {
                $table->string('status')->default('Active')->after('address');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guarantors', function (Blueprint $table) {
            if (Schema::hasColumn('guarantors', 'phone_number')) {
                $table->renameColumn('phone_number', 'phone');
            }
            if (Schema::hasColumn('guarantors', 'national_id_number')) {
                $table->renameColumn('national_id_number', 'id_number');
            }
            $table->dropColumn(['email', 'status']);
        });
    }
};
