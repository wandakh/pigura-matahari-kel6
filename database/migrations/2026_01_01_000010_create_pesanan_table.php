<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id');
            $table->string('no_nota', 30)
                ->unique('uq_pesanan_nota')
                ->comment('dibuat aplikasi, contoh PM-20261204-0001; tidak boleh kembar');
            $table->unsignedInteger('pelanggan_id')->index('ix_pesanan_pelanggan');
            $table->unsignedInteger('promosi_id')->nullable()->comment('promosi yang dipakai saat memesan (opsional)');
            $table->unsignedInteger('dicatat_oleh')->nullable()->comment('karyawan yang mencatat/mengonfirmasi; kosong untuk pengajuan daring yang belum dikonfirmasi');
            $table->enum('jenis', ['standar', 'custom']);
            $table->enum('asal', ['toko', 'daring']);
            $table->enum('status', [
                'menunggu_konfirmasi',
                'diterima',
                'menunggu_bahan',
                'dikerjakan',
                'selesai',
                'diambil_diantar',
                'dibatalkan',
            ])->default('menunggu_konfirmasi')->index('ix_pesanan_status');
            $table->date('tanggal_pesan')->index('ix_pesanan_tanggal');
            $table->date('target_selesai')->nullable();
            $table->text('catatan_khusus')->nullable();
            $table->string('kontak_dihubungi', 20)->nullable()->comment('kontak untuk dihubungi saat bahan siap');
            $table->enum('metode_penyerahan', ['diambil', 'diantar'])->nullable();
            $table->dateTime('tgl_penyerahan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('pelanggan_id', 'fk_pesanan_pelanggan')->references('id')->on('pelanggan');
            $table->foreign('promosi_id', 'fk_pesanan_promosi')->references('id')->on('promosi')->nullOnDelete();
            $table->foreign('dicatat_oleh', 'fk_pesanan_user')->references('id')->on('users');
        });

        DB::statement('ALTER TABLE pesanan ADD CONSTRAINT ck_pesanan_target CHECK (target_selesai IS NULL OR target_selesai >= tanggal_pesan)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
