<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->foreignId('editor_id')
                ->nullable()
                ->after('catatan')
                ->constrained('users')
                ->nullOnDelete();

            $table->boolean('pengerjaan_editor')
                ->default(false)
                ->after('editor_id');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->dropColumn('pengerjaan_editor');
            $table->dropConstrainedForeignId('editor_id');
        });
    }
};
