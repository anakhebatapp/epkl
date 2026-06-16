<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['presensi', 'jurnal']);
            $table->integer('points')->default(0);
            $table->date('date');
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });

        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('assessor_type', ['industri', 'guru']);
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('assessment_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criteria_id')->constrained('assessment_criteria')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('assessor_id');
            $table->integer('score')->default(0);
            $table->text('notes')->nullable();
            $table->integer('bulan');
            $table->integer('tahun');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('assessor_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('motivational_quotes', function (Blueprint $table) {
            $table->id();
            $table->text('quote');
            $table->string('author')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('motivational_quotes');
        Schema::dropIfExists('assessment_responses');
        Schema::dropIfExists('assessment_criteria');
        Schema::dropIfExists('activity_points');
    }
};
