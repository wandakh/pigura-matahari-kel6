<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('penerimaan_id')->index('ix_dpen_penerimaan');
            $table->unsignedInteger('detail_po_id')->index('ix_dpen_detail_po');
            $table->integer('jumlah_diterima');

            $table->foreign('penerimaan_id', 'fk_dpen_penerimaan')->references('id')->on('penerimaan_barang');
            $table->foreign('detail_po_id', 'fk_dpen_detail_po')->references('id')->on('detail_po');
        });

        DB::statement('ALTER TABLE detail_penerimaan ADD CONSTRAINT ck_dpen_jumlah CHECK (jumlah_diterima > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan');
    }
};
