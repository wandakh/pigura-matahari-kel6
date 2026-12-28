<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order', function (Blueprint $table) {
            $table->increments('id');
            $table->string('no_po', 30)->unique('uq_po_no');
            $table->unsignedInteger('distributor_id');
            $table->unsignedInteger('dibuat_oleh');
            $table->date('tanggal');
            $table->date('jadwal_kirim')->nullable();
            $table->enum('status', [
                'draft',
                'terkirim',
                'dikonfirmasi',
                'dikirim',
                'diterima',
                'tidak_tersedia',
            ])->default('draft');
            $table->text('catatan_distributor')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('distributor_id', 'fk_po_distributor')->references('id')->on('distributor');
            $table->foreign('dibuat_oleh', 'fk_po_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order');
    }
};
