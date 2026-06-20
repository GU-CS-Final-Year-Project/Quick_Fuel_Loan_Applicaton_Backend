<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bikes')) {
            Schema::create('bikes', function (Blueprint $table) {
                $table->id('bike_id');
                $table->foreignId('rider_id')->nullable()->constrained('riders', 'rider_id')->onDelete('set null');
                $table->string('bike_number')->unique();
                $table->string('make');
                $table->string('model');
                $table->integer('year')->nullable();
                $table->string('color')->nullable();
                $table->string('status')->default('Active');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bikes');
    }
};
