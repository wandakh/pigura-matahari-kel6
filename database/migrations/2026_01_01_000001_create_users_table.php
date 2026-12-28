<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100);
            $table->string('username', 50)->unique('uq_users_username');
            $table->string('email', 150)
                ->nullable()
                ->unique('uq_users_email')
                ->comment('wajib diisi saat pendaftaran pelanggan daring; dipakai untuk login alternatif');
            $table->string('password', 255)->comment('hash (bcrypt/argon), jangan simpan kata sandi asli');
            $table->enum('role', ['pemilik', 'karyawan', 'pelanggan']);
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
