<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_leads', function (Blueprint $table) {

            $table->id();

            $table->date('tanggal');

            // Customer Service
            $table->foreignId('cs_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Data Lead dan Spend
            $table->unsignedInteger('lead_cs')->nullable();
            $table->unsignedInteger('lead_ads')->nullable();
            $table->decimal('spend', 15, 2)->nullable();

            // Informasi input CS
            $table->timestamp('cs_input_at')->nullable();

            $table->foreignId('cs_input_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Informasi input Advertiser
            $table->timestamp('ads_input_at')->nullable();

            $table->foreignId('ads_input_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            // Mencegah duplikasi data harian
            $table->unique(['tanggal', 'cs_id']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_leads');
    }
};
