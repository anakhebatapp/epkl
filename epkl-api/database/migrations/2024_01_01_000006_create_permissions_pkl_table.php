<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('input_by')->nullable();
            $table->date('date');
            $table->enum('type', ['sakit', 'ijin']);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('input_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['user_id', 'date']);
            $table->index(['date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions_pkl');
    }
};
