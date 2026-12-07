<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_klarifikasi_mentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesan_id')
                ->constrained('pesan_chat_klarifikasi_packings')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // MENCEGAH MENTION DUPLIKAT DALAM SATU PESAN
            $table->unique(['pesan_id', 'user_id'], 'chat_mentions_user_unique');

            // OPTIMASI PENCARIAN NOTIFIKASI MENTION
            $table->index(['user_id', 'read_at'], 'chat_mentions_user_read_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_klarifikasi_mentions');
    }
};
