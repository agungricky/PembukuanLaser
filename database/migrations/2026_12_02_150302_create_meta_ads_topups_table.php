<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_ads_topups', function (Blueprint $table) {

            $table->id();

            $table->date('tanggal');

            $table->decimal('nominal', 15, 2);

            $table->text('catatan')->nullable();

            $table->string('bukti')->nullable();

            // Pengguna yang membuat data
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Pengguna yang terakhir mengubah data
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->softDeletes();

            $table->index('tanggal');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_ads_topups');
    }
};
