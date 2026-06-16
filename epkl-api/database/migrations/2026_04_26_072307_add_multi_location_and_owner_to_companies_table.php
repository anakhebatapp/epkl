<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('owner_name')->nullable()->after('name');
            $table->decimal('latitude_2', 10, 8)->nullable()->after('longitude');
            $table->decimal('longitude_2', 11, 8)->nullable()->after('latitude_2');
            $table->decimal('latitude_3', 10, 8)->nullable()->after('longitude_2');
            $table->decimal('longitude_3', 11, 8)->nullable()->after('latitude_3');
            $table->decimal('latitude_4', 10, 8)->nullable()->after('longitude_3');
            $table->decimal('longitude_4', 11, 8)->nullable()->after('latitude_4');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'owner_name',
                'latitude_2', 'longitude_2',
                'latitude_3', 'longitude_3',
                'latitude_4', 'longitude_4'
            ]);
        });
    }
};
