<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        if (!Schema::hasIndex('laporan_editor', 'laporan_editor_user_id_index')) {
            Schema::table('laporan_editor', function (Blueprint $table) {
                $table->index('user_id', 'laporan_editor_user_id_index');
            });
        }

        if (Schema::hasIndex('laporan_editor', 'laporan_editor_user_id_tanggal_unique')) {
            Schema::table('laporan_editor', function (Blueprint $table) {
                $table->dropUnique('laporan_editor_user_id_tanggal_unique');
            });
        }

        if (Schema::hasColumn('laporan_editor', 'tanggal')) {
            Schema::table('laporan_editor', function (Blueprint $table) {
                $table->dropColumn('tanggal');
            });
        }
    }

    public function down(): void
    {
        if (DB::table('laporan_editor')->exists()) {
            throw new \RuntimeException(
                'Rollback memerlukan pemulihan data tanggal terlebih dahulu.'
            );
        }

        Schema::table('laporan_editor', function (Blueprint $table) {
            $table->date('tanggal')->after('terselesaikan');
        });

        Schema::table('laporan_editor', function (Blueprint $table) {
            $table->unique(['user_id', 'tanggal']);
        });

        Schema::table('laporan_editor', function (Blueprint $table) {
            $table->dropIndex('laporan_editor_user_id_index');
        });
    }
};
