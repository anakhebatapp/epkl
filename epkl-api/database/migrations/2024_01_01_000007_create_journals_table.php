<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('kegiatan');
            $table->text('deskripsi');
            $table->json('photos')->nullable(); // Array of compressed image paths
            $table->boolean('reviewed_guru')->default(false);
            $table->boolean('reviewed_perusahaan')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'date']); // One journal per student per day
            $table->index(['date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
