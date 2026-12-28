<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promosi', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('dibuat_oleh');
            $table->string('judul', 150);
            $table->text('isi')->nullable();
            $table->enum('jenis_potongan', ['persen', 'nominal'])->default('persen');
            $table->decimal('nilai_potongan', 12, 2)->default(0);
            $table->enum('berlaku_untuk', ['semua', 'standar', 'custom'])->default('semua');
            $table->unsignedInteger('model_id')->nullable()->comment('kosong bila berlaku untuk semua model pigura');
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('dibuat_oleh', 'fk_promosi_user')->references('id')->on('users');
            $table->foreign('model_id', 'fk_promosi_model')->references('id')->on('model_pigura')->nullOnDelete();
        });

        DB::statement("ALTER TABLE promosi ADD CONSTRAINT ck_promosi_tanggal CHECK (mulai IS NULL OR selesai IS NULL OR selesai >= mulai)");
        DB::statement("ALTER TABLE promosi ADD CONSTRAINT ck_promosi_nilai CHECK (nilai_potongan >= 0 AND (jenis_potongan <> 'persen' OR nilai_potongan <= 100))");
    }

    public function down(): void
    {
        Schema::dropIfExists('promosi');
    }
};
