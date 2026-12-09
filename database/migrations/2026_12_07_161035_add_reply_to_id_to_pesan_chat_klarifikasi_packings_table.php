<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan_chat_klarifikasi_packings', function (Blueprint $table) {
            $table->foreignId('reply_to_id')
                ->nullable()
                ->after('chat_id')
                ->constrained('pesan_chat_klarifikasi_packings')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pesan_chat_klarifikasi_packings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
        });
    }
};