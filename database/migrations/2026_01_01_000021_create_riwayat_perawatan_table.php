<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_perawatan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('jadwal_id')->index('ix_riwayat_jadwal');
            $table->unsignedInteger('dikonfirmasi_oleh');
            $table->date('tanggal_dilaksanakan');
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('jadwal_id', 'fk_rp_jadwal')->references('id')->on('jadwal_perawatan');
            $table->foreign('dikonfirmasi_oleh', 'fk_rp_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perawatan');
    }
};
