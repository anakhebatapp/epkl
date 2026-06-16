<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->decimal('check_in_lat', 10, 8)->nullable();
            $table->decimal('check_in_lng', 11, 8)->nullable();
            $table->decimal('check_out_lat', 10, 8)->nullable();
            $table->decimal('check_out_lng', 11, 8)->nullable();
            $table->string('check_in_photo')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->unsignedBigInteger('manual_by')->nullable();
            $table->text('manual_note')->nullable();
            $table->integer('jp_earned')->default(0);
            $table->timestamps();

            $table->foreign('manual_by')->references('id')->on('users')->nullOnDelete();
            $table->unique(['user_id', 'date']); // One attendance record per student per day
            $table->index(['date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
