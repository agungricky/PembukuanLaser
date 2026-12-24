<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // TAMBAHKAN INDEX PERFORMA ADVERTISER
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            // INDEX PERFORMA META KESELURUHAN
            $table->index(
                ['platform', 'status', 'tanggal'],
                'pesanan_meta_performa_idx'
            );

            // INDEX PERFORMA INDIVIDUAL CS
            $table->index(
                ['platform', 'id_user', 'tanggal'],
                'pesanan_meta_cs_idx'
            );
        });
    }

    // HAPUS INDEX JIKA MIGRATION DIROLLBACK
    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropIndex('pesanan_meta_performa_idx');
            $table->dropIndex('pesanan_meta_cs_idx');
        });
    }
};