<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_po', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('po_id')->index('ix_detail_po_po');
            $table->unsignedInteger('bahan_baku_id')->nullable();
            $table->unsignedInteger('pigura_standar_id')->nullable();
            $table->integer('jumlah');
            $table->decimal('harga_kesepakatan', 12, 2)->nullable()->comment('diisi setelah distributor mengonfirmasi; dasar riwayat harga beli');

            $table->foreign('po_id', 'fk_dpo_po')->references('id')->on('purchase_order')->cascadeOnDelete();
            $table->foreign('bahan_baku_id', 'fk_dpo_bahan')->references('id')->on('bahan_baku');
            $table->foreign('pigura_standar_id', 'fk_dpo_standar')->references('id')->on('pigura_standar');
        });

        DB::statement('ALTER TABLE detail_po ADD CONSTRAINT ck_dpo_jumlah CHECK (jumlah > 0)');
        DB::statement('ALTER TABLE detail_po ADD CONSTRAINT ck_dpo_harga CHECK (harga_kesepakatan IS NULL OR harga_kesepakatan >= 0)');
        DB::statement('ALTER TABLE detail_po ADD CONSTRAINT ck_dpo_satu CHECK ((bahan_baku_id IS NULL) <> (pigura_standar_id IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_po');
    }
};
