<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_klarifikasi_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')
                ->constrained('chat_klarifikasi_packings')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('last_message_id')
                ->nullable()
                ->constrained('pesan_chat_klarifikasi_packings')
                ->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // SATU STATUS BACA PER USER DALAM SETIAP CHAT
            $table->unique(['chat_id', 'user_id'], 'chat_reads_user_unique');
            $table->index(['user_id', 'chat_id'], 'chat_reads_user_chat_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_klarifikasi_reads');
    }
};
