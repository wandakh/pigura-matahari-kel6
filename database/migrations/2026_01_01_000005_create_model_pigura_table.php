<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_pigura', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
            $table->string('foto', 255)->nullable();
            $table->decimal('harga', 12, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        DB::statement('ALTER TABLE model_pigura ADD CONSTRAINT ck_model_harga CHECK (harga >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('model_pigura');
    }
};
