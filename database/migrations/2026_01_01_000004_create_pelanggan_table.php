<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')
                ->nullable()
                ->unique('uq_pelanggan_user')
                ->comment('kosong bila pelanggan hanya dicatat di toko (tanpa akun)');
            $table->unsignedInteger('sumber_info_id')->nullable();
            $table->string('nama', 100)->index('ix_pelanggan_nama');
            $table->enum('jenis', ['individu', 'institusi', 'reseller'])->default('individu');
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('user_id', 'fk_pelanggan_user')->references('id')->on('users');
            $table->foreign('sumber_info_id', 'fk_pelanggan_sumber')->references('id')->on('sumber_info');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
