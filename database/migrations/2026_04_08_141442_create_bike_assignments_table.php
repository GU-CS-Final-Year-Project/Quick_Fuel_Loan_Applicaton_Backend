<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bike_assignments', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->foreignId('bike_id')->constrained('bikes', 'bike_id')->onDelete('cascade');
            $table->foreignId('rider_id')->constrained('riders', 'rider_id')->onDelete('cascade');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('returned_at')->nullable();
            $table->string('status')->default('Active'); // Active, Returned, Revoked
            $table->text('condition_out')->nullable();
            $table->text('condition_in')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->timestamps();
        });

        // Copy any existing rider links to the new table
        DB::statement('
            INSERT INTO bike_assignments (bike_id, rider_id, assigned_at, created_at, updated_at)
            SELECT bike_id, rider_id, NOW(), NOW(), NOW()
            FROM bikes
            WHERE rider_id IS NOT NULL
        ');

        // Then drop rider_id
        Schema::table('bikes', function (Blueprint $table) {
            $table->dropForeign(['rider_id']); // using the default convention
            $table->dropColumn('rider_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bikes', function (Blueprint $table) {
            $table->foreignId('rider_id')->nullable()->constrained('riders', 'rider_id')->onDelete('set null');
        });

        Schema::dropIfExists('bike_assignments');
    }
};

