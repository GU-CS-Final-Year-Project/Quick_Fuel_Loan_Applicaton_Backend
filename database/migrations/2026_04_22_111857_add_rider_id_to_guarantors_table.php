<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guarantors', function (Blueprint $table) {
            $table->unsignedBigInteger('rider_id')->nullable()->after('loan_id');
            $table->foreign('rider_id')->references('rider_id')->on('riders')->nullOnDelete();

            // loan_id becomes optional (guarantor can belong to rider directly)
            $table->unsignedBigInteger('loan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('guarantors', function (Blueprint $table) {
            $table->dropForeign(['rider_id']);
            $table->dropColumn('rider_id');
        });
    }
};
