<?php
/**
 * Fix 500 Internal Server Error for Images in Storage.
 * Cari dan timpa .htaccess yang memblokir akses di direktori storage.
 */

$storageRoot = __DIR__ . '/storage';
$appPath = $storageRoot . '/app';
$publicPath = $appPath . '/public';

echo "<h2>🔧 Fix 500 Error in Storage Images</h2>";

$htaccessFiles = [
    $storageRoot . '/.htaccess',
    $appPath . '/.htaccess',
    $publicPath . '/.htaccess'
];

// Hapus .htaccess yang mungkin memblokir akses (seperti "Deny from all" atau rewrite yang salah)
foreach ($htaccessFiles as $file) {
    if (file_exists($file)) {
        unlink($file);
        echo "✅ Dihapus file yang mungkin bermasalah: <code>$file</code><br>";
    }
}

// Buat 1 file .htaccess bersih DI DALAM folder `storage/app/public` untuk MENGIZINKAN akses gambar
$safeHtaccess = $publicPath . '/.htaccess';
$safeContent = "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all granted\n</IfModule>";

file_put_contents($safeHtaccess, $safeContent);
echo "✅ Dibuat perlindungan aman untuk gambar di: <code>$safeHtaccess</code><br><br>";

echo "<h3>Coba akses foto Anda sekarang!</h3>";
echo "Silakan refresh atau klik pratinjau gambar di dashboard Anda.<br><br>";

echo "<strong style='color:red'>⚠️ JANGAN LUPA HAPUS FILE INI (fix-image-500.php) DARI SERVER SETELAH SELESAI!</strong>";
