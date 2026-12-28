<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100)->unique('uq_bahan_nama');
            $table->string('satuan', 20);
            $table->integer('stok')->default(0);
            $table->integer('batas_minimum')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        DB::statement('ALTER TABLE bahan_baku ADD CONSTRAINT ck_bahan_stok CHECK (stok >= 0)');
        DB::statement('ALTER TABLE bahan_baku ADD CONSTRAINT ck_bahan_batas CHECK (batas_minimum >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};
