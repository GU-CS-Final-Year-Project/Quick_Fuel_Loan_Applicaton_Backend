<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $table) {
                $table->id('message_id');
                $table->foreignId('sender_id')->constrained('users', 'user_id')->onDelete('cascade');
                $table->foreignId('receiver_id')->constrained('users', 'user_id')->onDelete('cascade');
                $table->text('message_text');
                $table->string('status')->default('sent');
                $table->string('message_type')->default('text');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
