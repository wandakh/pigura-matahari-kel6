<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_pembayaran', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('metode', ['transfer', 'qris']);
            $table->string('nama_bank', 50)->nullable();
            $table->string('no_rekening', 30)->nullable();
            $table->string('atas_nama', 100);
            $table->string('gambar_qris', 255)->nullable()->comment('path gambar QRIS statis toko');
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        DB::statement("ALTER TABLE akun_pembayaran ADD CONSTRAINT ck_akun_isi CHECK ((metode = 'transfer' AND nama_bank IS NOT NULL AND no_rekening IS NOT NULL) OR (metode = 'qris' AND gambar_qris IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_pembayaran');
    }
};
