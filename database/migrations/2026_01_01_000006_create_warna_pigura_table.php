<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warna_pigura', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('model_id');
            $table->string('nama_warna', 50);

            $table->unique(['model_id', 'nama_warna'], 'uq_warna_model_nama');
            // Dipakai oleh foreign key gabungan dari detail_pesanan agar warna selalu cocok dengan model.
            $table->unique(['id', 'model_id'], 'uq_warna_id_model');
            $table->foreign('model_id', 'fk_warna_model')->references('id')->on('model_pigura');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warna_pigura');
    }
};
