<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add ePKL columns to users table
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('nis_nip')->nullable()->after('username');
            $table->enum('role', ['admin', 'guru', 'siswa', 'perusahaan', 'ortu'])->default('siswa')->after('nis_nip');
            $table->enum('jurusan', [
                'Teknik Kendaraan Ringan',
                'Teknik Sepeda Motor',
                'Desain Komunikasi Visual',
                'Animasi'
            ])->nullable()->after('role');
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete()->after('jurusan');
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete()->after('class_id');
            $table->unsignedBigInteger('guru_pembimbing_id')->nullable()->after('company_id');
            $table->string('pembimbing_industri')->nullable()->after('guru_pembimbing_id');
            $table->string('wa_group_link')->nullable()->after('pembimbing_industri');
            $table->string('avatar')->nullable()->after('wa_group_link');
            $table->boolean('is_active')->default(true)->after('avatar');
            $table->boolean('is_demo')->default(false)->after('is_active');

            // Make email nullable (keep column but don't require it)
            $table->string('email')->nullable()->change();

            $table->foreign('guru_pembimbing_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['guru_pembimbing_id']);
            $table->dropForeign(['class_id']);
            $table->dropForeign(['company_id']);
            $table->dropColumn([
                'username', 'nis_nip', 'role', 'jurusan',
                'class_id', 'company_id', 'guru_pembimbing_id',
                'pembimbing_industri', 'wa_group_link', 'avatar',
                'is_active', 'is_demo'
            ]);
        });
    }
};
