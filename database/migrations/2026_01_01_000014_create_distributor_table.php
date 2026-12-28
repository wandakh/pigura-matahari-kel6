<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributor', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100)->unique('uq_distributor_nama');
            $table->string('kontak', 50)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributor');
    }
};
