<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('pesanan_id')->index('ix_pembayaran_pesanan');
            $table->enum('jenis', ['dp', 'pelunasan']);
            $table->enum('metode', ['tunai', 'transfer', 'qris']);
            $table->decimal('nominal', 12, 2);
            $table->dateTime('tanggal')->useCurrent()->index('ix_pembayaran_tanggal');
            $table->enum('status', ['menunggu_verifikasi', 'terverifikasi', 'ditolak'])
                ->default('terverifikasi')
                ->comment('pesanan toko langsung terverifikasi; pembayaran daring menunggu cek Karyawan');
            $table->unsignedInteger('akun_pembayaran_id')->nullable()->comment('rekening/QRIS tujuan; kosong untuk tunai');
            $table->string('bukti_path', 255)->nullable()->comment('foto bukti transfer/QRIS dari pelanggan');
            $table->string('no_referensi', 100)->nullable()->comment('nomor referensi di mutasi rekening/notifikasi QRIS');
            $table->unsignedInteger('dibuat_oleh')->comment('karyawan (toko) atau pelanggan (unggah bukti daring)');
            $table->unsignedInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->text('catatan')->nullable()->comment('alasan bila ditolak');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('pesanan_id', 'fk_bayar_pesanan')->references('id')->on('pesanan');
            $table->foreign('akun_pembayaran_id', 'fk_bayar_akun')->references('id')->on('akun_pembayaran');
            $table->foreign('dibuat_oleh', 'fk_bayar_dibuat')->references('id')->on('users');
            $table->foreign('diverifikasi_oleh', 'fk_bayar_verif')->references('id')->on('users');
        });

        DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT ck_bayar_nominal CHECK (nominal > 0)');
        DB::statement("ALTER TABLE pembayaran ADD CONSTRAINT ck_bayar_tunai CHECK (metode <> 'tunai' OR (status = 'terverifikasi' AND akun_pembayaran_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
