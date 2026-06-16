<?php
/**
 * Fix storage access: buat .htaccess di folder storage
 * untuk redirect URL ke lokasi file yang benar.
 * HAPUS SETELAH SELESAI!
 */

$storagePath = __DIR__ . '/storage';
$htaccessPath = $storagePath . '/.htaccess';

$htaccessContent = '<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /storage/
    RewriteRule ^(.*)$ app/public/$1 [L]
</IfModule>
';

echo "<h2>🔧 Fix Storage Access</h2>";

// Write .htaccess
file_put_contents($htaccessPath, $htaccessContent);
echo "✅ File <code>.htaccess</code> berhasil dibuat di folder <code>storage/</code><br><br>";

echo "Isi .htaccess:<br>";
echo "<pre>" . htmlspecialchars($htaccessContent) . "</pre>";

// Test URL
echo "<h3>Test Akses Foto:</h3>";
$testUrl = 'https://ejurnal.smk1kawunganten.sch.id/storage/journals/11/2026-04-30_153154_69f3137a9b9db.webp';
echo "<a href='{$testUrl}' target='_blank'>Klik untuk test foto</a><br><br>";

echo "<strong style='color:red'>⚠️ HAPUS FILE INI (fix-storage3.php) DARI SERVER SETELAH SELESAI!</strong>";
