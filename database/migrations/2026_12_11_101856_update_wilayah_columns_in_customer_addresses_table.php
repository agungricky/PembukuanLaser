<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('id_alamat_mengantar', 24)->nullable()->after('no_pesanan');
            $table->string('provinsi')->nullable()->change();
            $table->string('kabupaten_kota')->nullable()->change();
            $table->string('kecamatan')->nullable()->change();
            $table->string('desa')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn('id_alamat_mengantar');
            $table->string('provinsi', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('kabupaten_kota', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('kecamatan', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('desa', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
        });
    }
};
