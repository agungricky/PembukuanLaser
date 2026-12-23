<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resi_pages', function (Blueprint $table) {
            $table->index('resi_import_id', 'resi_pages_resi_import_id_index');
        });

        Schema::table('resi_pages', function (Blueprint $table) {
            $table->dropUnique('resi_pages_resi_import_id_halaman_unique');
            $table->unique(
                ['resi_import_id', 'halaman', 'no_pesanan'],
                'resi_pages_import_page_order_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('resi_pages', function (Blueprint $table) {
            $table->dropUnique('resi_pages_import_page_order_unique');
            $table->unique(
                ['resi_import_id', 'halaman'],
                'resi_pages_resi_import_id_halaman_unique'
            );
        });

        Schema::table('resi_pages', function (Blueprint $table) {
            $table->dropIndex('resi_pages_resi_import_id_index');
        });
    }
};
