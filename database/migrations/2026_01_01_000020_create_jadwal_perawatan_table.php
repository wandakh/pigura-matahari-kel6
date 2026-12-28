<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_perawatan', function (Blueprint $table) {
            $table->increments('id');
            $table->string('tugas', 100);
            $table->integer('interval_hari');
            $table->date('tanggal_berikutnya');
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        DB::statement('ALTER TABLE jadwal_perawatan ADD CONSTRAINT ck_jadwal_interval CHECK (interval_hari > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_perawatan');
    }
};
