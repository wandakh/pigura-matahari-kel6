<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('pesanan_id')->index('ix_detail_pesanan_pesanan');
            $table->unsignedInteger('model_id');
            $table->unsignedInteger('warna_id')->nullable();
            $table->unsignedInteger('pigura_standar_id')->nullable()->comment('terisi untuk pesanan standar; kosong untuk custom');
            $table->string('jenis_bingkai', 50)->nullable();
            $table->decimal('panjang_cm', 6, 1)->nullable()->comment('wajib untuk custom');
            $table->decimal('lebar_cm', 6, 1)->nullable()->comment('wajib untuk custom');
            $table->integer('jumlah')->default(1);
            $table->decimal('harga_satuan', 12, 2)->comment('harga saat pesanan dibuat (snapshot), tidak ikut berubah bila katalog berubah');

            $table->foreign('pesanan_id', 'fk_dp_pesanan')->references('id')->on('pesanan')->cascadeOnDelete();
            $table->foreign('model_id', 'fk_dp_model')->references('id')->on('model_pigura');
            $table->foreign(['warna_id', 'model_id'], 'fk_dp_warna')->references(['id', 'model_id'])->on('warna_pigura');
            $table->foreign('pigura_standar_id', 'fk_dp_standar')->references('id')->on('pigura_standar');
        });

        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT ck_dp_jumlah CHECK (jumlah > 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT ck_dp_harga CHECK (harga_satuan >= 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT ck_dp_ukuran CHECK ((pigura_standar_id IS NOT NULL AND panjang_cm IS NULL AND lebar_cm IS NULL) OR (pigura_standar_id IS NULL AND panjang_cm IS NOT NULL AND lebar_cm IS NOT NULL AND panjang_cm > 0 AND lebar_cm > 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};
