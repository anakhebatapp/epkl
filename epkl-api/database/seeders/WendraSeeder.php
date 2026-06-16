<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class WendraSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $company = \App\Models\Company::firstOrCreate(
            ['name' => 'Visualoka'],
            [
                'username' => 'visualoka',
                'password' => \Illuminate\Support\Facades\Hash::make('visualoka123'),
                'alamat' => 'Jl. Visualoka',
                'latitude' => -7.667638926603214,
                'longitude' => 109.26290771414442,
                'is_active' => true,
            ]
        );

        // Update if already exists
        $company->update([
            'latitude' => -7.667638926603214,
            'longitude' => 109.26290771414442,
        ]);

        $kelas = \App\Models\SchoolClass::firstOrCreate(
            ['name' => 'XII Animasi 1'],
            ['jurusan' => 'Animasi']
        );

        $student = \App\Models\User::firstOrCreate(
            ['username' => 'wendra.saputra'],
            [
                'name' => 'Wendra Saputra',
                'password' => \Illuminate\Support\Facades\Hash::make('siswa123'),
                'role' => 'siswa',
                'company_id' => $company->id,
                'class_id' => $kelas->id,
                'is_active' => true,
            ]
        );

        // Update if already exists
        $student->update([
            'password' => \Illuminate\Support\Facades\Hash::make('siswa123'),
            'company_id' => $company->id,
        ]);
    }
}
