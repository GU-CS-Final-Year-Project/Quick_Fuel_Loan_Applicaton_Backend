<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // Secure token embedded in the QR code
            $table->string('qr_token', 64)->nullable()->unique()->after('voucher_code');
            // When the QR was scanned and fuel dispensed
            $table->timestamp('fuelled_at')->nullable()->after('approval_date');
            // Who scanned (user_id of attendant)
            $table->unsignedBigInteger('fuelled_by')->nullable()->after('fuelled_at');
            $table->foreign('fuelled_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['fuelled_by']);
            $table->dropColumn(['qr_token', 'fuelled_at', 'fuelled_by']);
        });
    }
};
