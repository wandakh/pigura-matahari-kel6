<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan_barang', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('po_id')->index('ix_penerimaan_po');
            $table->unsignedInteger('diterima_oleh');
            $table->date('tanggal_terima');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('po_id', 'fk_pb_po')->references('id')->on('purchase_order');
            $table->foreign('diterima_oleh', 'fk_pb_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_barang');
    }
};
