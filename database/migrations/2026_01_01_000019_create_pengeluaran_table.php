<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('dicatat_oleh');
            $table->unsignedInteger('karyawan_id')->nullable()->comment('penerima gaji; wajib bila kategori gaji, kosong bila bukan');
            $table->enum('kategori', ['bahan', 'operasional', 'perawatan', 'gaji']);
            $table->date('tanggal')->index('ix_pengeluaran_tanggal');
            $table->decimal('nominal', 12, 2);
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('dicatat_oleh', 'fk_peng_user')->references('id')->on('users');
            $table->foreign('karyawan_id', 'fk_peng_karyawan')->references('id')->on('users');
        });

        DB::statement('ALTER TABLE pengeluaran ADD CONSTRAINT ck_peng_nominal CHECK (nominal > 0)');
        DB::statement("ALTER TABLE pengeluaran ADD CONSTRAINT ck_peng_gaji CHECK ((kategori = 'gaji' AND karyawan_id IS NOT NULL) OR (kategori <> 'gaji' AND karyawan_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
