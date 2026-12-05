<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan_chat_klarifikasi_packings', function (Blueprint $table) {
            $table->text('pesan')->nullable()->change();
            $table->string('media_path', 1024)->nullable()->after('pesan');
            $table->string('media_name', 255)->nullable()->after('media_path');
            $table->string('media_mime', 100)->nullable()->after('media_name');
            $table->unsignedInteger('media_size')->nullable()->after('media_mime');
        });
    }

    public function down(): void
    {
        Schema::table('pesan_chat_klarifikasi_packings', function (Blueprint $table) {
            $table->dropColumn([
                'media_path',
                'media_name',
                'media_mime',
                'media_size',
            ]);
            $table->text('pesan')->nullable(false)->change();
        });
    }
};
