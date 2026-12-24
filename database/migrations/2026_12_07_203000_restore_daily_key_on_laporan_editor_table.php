<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('laporan_editor', 'tanggal')) {
            Schema::table('laporan_editor', function (Blueprint $table) {
                $table->date('tanggal')->nullable()->after('terselesaikan');
            });
        }

        DB::table('laporan_editor')
            ->whereNull('tanggal')
            ->update(['tanggal' => DB::raw('DATE(created_at)')]);

        $indexes = collect(Schema::getIndexes('laporan_editor'))->pluck('name');

        Schema::table('laporan_editor', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('laporan_editor_user_id_unique')) {
                $table->dropUnique('laporan_editor_user_id_unique');
            }

            if (! $indexes->contains('laporan_editor_user_id_tanggal_unique')) {
                $table->unique(['user_id', 'tanggal'], 'laporan_editor_user_id_tanggal_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporan_editor', function (Blueprint $table) {
            $table->dropUnique('laporan_editor_user_id_tanggal_unique');
            $table->unique('user_id', 'laporan_editor_user_id_unique');
            $table->dropColumn('tanggal');
        });
    }
};
