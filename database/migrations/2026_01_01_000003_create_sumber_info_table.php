<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sumber_info', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 50)->unique('uq_sumber_info_nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sumber_info');
    }
};
