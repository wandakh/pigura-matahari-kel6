<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pigura_standar', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('ukuran', ['4R', '5R', '6R', '8R', '12R'])->unique('uq_pigura_standar_ukuran');
            $table->decimal('harga', 12, 2)->default(0);
            $table->integer('stok')->default(0);
            $table->integer('batas_minimum')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        DB::statement('ALTER TABLE pigura_standar ADD CONSTRAINT ck_pstd_harga CHECK (harga >= 0)');
        DB::statement('ALTER TABLE pigura_standar ADD CONSTRAINT ck_pstd_stok CHECK (stok >= 0)');
        DB::statement('ALTER TABLE pigura_standar ADD CONSTRAINT ck_pstd_batas CHECK (batas_minimum >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pigura_standar');
    }
};
