<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->timestamp('pengerjaan_editor_at')
                ->nullable()
                ->default(null)
                ->after('pengerjaan_editor');
        });

        DB::table('pesanan_per_produk')
            ->where('pengerjaan_editor', true)
            ->update(['pengerjaan_editor_at' => now()]);

        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->dropColumn('pengerjaan_editor');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->boolean('pengerjaan_editor')
                ->default(false)
                ->after('pengerjaan_editor_at');
        });

        DB::table('pesanan_per_produk')
            ->whereNotNull('pengerjaan_editor_at')
            ->update(['pengerjaan_editor' => true]);

        Schema::table('pesanan_per_produk', function (Blueprint $table) {
            $table->dropColumn('pengerjaan_editor_at');
        });
    }
};
