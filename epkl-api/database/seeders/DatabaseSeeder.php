<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\SchoolClass;
use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\MotivationalQuote;
use App\Models\AppSetting;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // === App Settings ===
        AppSetting::setValue('jp_divisor', '30', 'Pembagi menit untuk JP (default 30)');
        AppSetting::setValue('gps_radius_meters', '100', 'Radius GPS toleransi (meter)');
        AppSetting::setValue('attendance_tolerance_minutes', '60', 'Toleransi menit untuk absen ulang');
        AppSetting::setValue('tahun_ajaran', '2026/2027', 'Tahun ajaran aktif');
        AppSetting::setValue('periode_mulai', '2026-06-01', 'Tanggal mulai PKL');
        AppSetting::setValue('periode_selesai', '2026-12-31', 'Tanggal selesai PKL');

        // === Classes ===
        $classes = [];
        foreach (['TKR' => 'Teknik Kendaraan Ringan', 'TSM' => 'Teknik Sepeda Motor', 'DKV' => 'Desain Komunikasi Visual', 'ANI' => 'Animasi'] as $code => $jurusan) {
            for ($i = 1; $i <= 2; $i++) {
                $classes[] = SchoolClass::create([
                    'name' => "XII {$code} {$i}",
                    'jurusan' => $jurusan,
                    'tahun_ajaran' => '2026/2027',
                ]);
            }
        }

        // === Admin ===
        User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'password' => 'admin123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // === Companies (Demo) ===
        $company1 = Company::create([
            'name' => 'CV Maju Jaya',
            'alamat' => 'Jl. Raya Kawunganten No. 10',
            'owner' => 'Budi Santoso',
            'bidang_usaha' => 'Bengkel Otomotif',
            'username' => 'majujaya',
            'password' => bcrypt('demo123'),
        ]);
        CompanyLocation::create([
            'company_id' => $company1->id,
            'label' => 'Bengkel Utama',
            'latitude' => -7.4400, // Kawunganten area
            'longitude' => 109.0800,
            'radius_meters' => 100,
        ]);

        $company2 = Company::create([
            'name' => 'PT Kreatif Digital',
            'alamat' => 'Jl. Sudirman No. 5, Cilacap',
            'owner' => 'Sari Dewi',
            'bidang_usaha' => 'Desain Grafis & Multimedia',
            'username' => 'kreatifdigital',
            'password' => bcrypt('demo123'),
        ]);
        CompanyLocation::create([
            'company_id' => $company2->id,
            'label' => 'Kantor Utama',
            'latitude' => -7.7266,
            'longitude' => 109.0154,
            'radius_meters' => 100,
        ]);

        // === Guru Pembimbing (Demo) ===
        $guru1 = User::create([
            'name' => 'Pak Ahmad Hidayat',
            'username' => 'ahmad.guru',
            'password' => 'guru123',
            'nis_nip' => '198501012010011001',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'name' => 'Bu Rina Kusuma',
            'username' => 'rina.guru',
            'password' => 'guru123',
            'nis_nip' => '198703152011012002',
            'role' => 'guru',
            'is_active' => true,
        ]);

        // === Perusahaan User (for login) ===
        User::create([
            'name' => 'CV Maju Jaya',
            'username' => 'perusahaan.majujaya',
            'password' => 'demo123',
            'role' => 'perusahaan',
            'company_id' => $company1->id,
            'is_active' => true,
        ]);

        // === Siswa (Demo - 5 students) ===
        $demoStudents = [
            ['name' => 'Andi Prasetyo', 'nis' => '12001', 'jurusan' => 'Teknik Kendaraan Ringan', 'class' => 0, 'company' => $company1->id, 'guru' => $guru1->id],
            ['name' => 'Budi Hartono', 'nis' => '12002', 'jurusan' => 'Teknik Kendaraan Ringan', 'class' => 0, 'company' => $company1->id, 'guru' => $guru1->id],
            ['name' => 'Citra Dewi', 'nis' => '12003', 'jurusan' => 'Desain Komunikasi Visual', 'class' => 4, 'company' => $company2->id, 'guru' => $guru2->id],
            ['name' => 'Dian Sari', 'nis' => '12004', 'jurusan' => 'Animasi', 'class' => 6, 'company' => $company2->id, 'guru' => $guru2->id],
            ['name' => 'Demo Siswa', 'nis' => '99999', 'jurusan' => 'Teknik Kendaraan Ringan', 'class' => 0, 'company' => $company1->id, 'guru' => $guru1->id],
        ];

        foreach ($demoStudents as $s) {
            User::create([
                'name' => $s['name'],
                'username' => strtolower(str_replace(' ', '.', $s['name'])),
                'password' => 'siswa123',
                'nis_nip' => $s['nis'],
                'role' => 'siswa',
                'jurusan' => $s['jurusan'],
                'class_id' => $classes[$s['class']]->id,
                'company_id' => $s['company'],
                'guru_pembimbing_id' => $s['guru'],
                'pembimbing_industri' => 'Bapak/Ibu Pembimbing',
                'wa_group_link' => 'https://chat.whatsapp.com/demo',
                'is_active' => true,
                'is_demo' => $s['name'] === 'Demo Siswa',
            ]);
        }

        // === Orang Tua (Demo) ===
        User::create([
            'name' => 'Orang Tua Andi',
            'username' => 'ortu.andi',
            'password' => 'ortu123',
            'role' => 'ortu',
            'is_active' => true,
        ]);

        // === Motivational Quotes ===
        $quotes = [
            ['quote' => 'Kesuksesan dimulai dari langkah kecil yang konsisten.', 'author' => 'ePKL v3'],
            ['quote' => 'PKL adalah jembatan antara ilmu di sekolah dan dunia kerja nyata.', 'author' => 'Motivasi PKL'],
            ['quote' => 'Jangan takut gagal, karena kegagalan adalah guru terbaik.', 'author' => 'Pepatah'],
            ['quote' => 'Disiplin adalah kunci keberhasilan di dunia kerja.', 'author' => 'Motivasi'],
            ['quote' => 'Manfaatkan waktu PKL sebaik mungkin, ini investasi masa depanmu!', 'author' => 'ePKL v3'],
            ['quote' => 'Setiap hari adalah kesempatan baru untuk belajar.', 'author' => 'Inspirasi'],
            ['quote' => 'Bekerja keras dalam diam, biarkan hasilnya yang berbicara.', 'author' => 'Motivasi Kerja'],
            ['quote' => 'Jadilah profesional sejak dini, mulai dari PKL ini.', 'author' => 'ePKL v3'],
        ];
        foreach ($quotes as $q) {
            MotivationalQuote::create([...$q, 'is_active' => true]);
        }
    }
}
