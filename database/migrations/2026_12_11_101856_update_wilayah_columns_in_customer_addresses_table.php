<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_addresses', 'id_alamat_mengantar')) {
                $table->string('id_alamat_mengantar', 24)->nullable()->after('no_pesanan');
            }

            $table->string('provinsi')->nullable()->change();
            $table->string('kabupaten_kota')->nullable()->change();
            $table->string('kecamatan')->nullable()->change();
            $table->string('desa')->nullable()->change();

            if (!Schema::hasColumn('customer_addresses', 'kodepos')) {
                $table->string('kodepos', 255)->nullable()->after('desa');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            if (Schema::hasColumn('customer_addresses', 'id_alamat_mengantar')) {
                $table->dropColumn('id_alamat_mengantar');
            }

            if (Schema::hasColumn('customer_addresses', 'kodepos')) {
                $table->dropColumn('kodepos');
            }

            $table->string('provinsi', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('kabupaten_kota', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('kecamatan', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
            $table->string('desa', 255)->nullable()->default(null)->collation('utf8mb4_unicode_ci')->change();
        });
    }
};
