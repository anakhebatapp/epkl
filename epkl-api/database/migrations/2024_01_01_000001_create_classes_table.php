<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "XII TKR 1"
            $table->enum('jurusan', [
                'Teknik Kendaraan Ringan',
                'Teknik Sepeda Motor',
                'Desain Komunikasi Visual',
                'Animasi'
            ]);
            $table->string('tahun_ajaran')->default('2026/2027');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
