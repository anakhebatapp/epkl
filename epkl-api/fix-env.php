<?php
/**
 * Fix APP_URL di .env server.
 * Upload ke root Laravel, akses via browser, lalu HAPUS!
 * URL: https://ejurnal.smk1kawunganten.sch.id/fix-env.php
 */

$envPath = __DIR__ . '/.env';
$envContent = file_get_contents($envPath);

// Show current
echo "<h2>🔧 Fix APP_URL</h2>";

if (preg_match('/^APP_URL=(.*)$/m', $envContent, $matches)) {
    echo "APP_URL saat ini: <b>" . trim($matches[1]) . "</b><br><br>";
}

// Replace APP_URL
$newEnv = preg_replace(
    '/^APP_URL=.*$/m',
    'APP_URL=https://ejurnal.smk1kawunganten.sch.id',
    $envContent
);

if ($newEnv !== $envContent) {
    file_put_contents($envPath, $newEnv);
    echo "✅ APP_URL berhasil diubah menjadi: <b>https://ejurnal.smk1kawunganten.sch.id</b><br><br>";
} else {
    echo "APP_URL sudah benar, tidak perlu diubah.<br><br>";
}

// Also clear config cache
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

Artisan::call('config:clear');
echo "✅ Config cache cleared<br>";
Artisan::call('cache:clear');
echo "✅ Application cache cleared<br>";

// Verify
echo "<br><b>Verifikasi:</b><br>";
echo "APP_URL sekarang: " . config('app.url') . "<br>";

$testUrl = Storage::disk('public')->url('test.txt');
echo "Storage URL contoh: " . $testUrl . "<br>";

echo "<br><strong style='color:red'>⚠️ HAPUS FILE INI (fix-env.php) DARI SERVER SETELAH SELESAI!</strong>";
