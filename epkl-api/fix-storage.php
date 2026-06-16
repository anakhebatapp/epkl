<?php
/**
 * Cek dan perbaiki masalah storage di server.
 * Upload ke root Laravel, akses via browser, lalu HAPUS setelah selesai!
 * URL: https://ejurnal.smk1kawunganten.sch.id/fix-storage.php
 */

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "<h2>🔧 Storage Diagnostic & Fix</h2>";

// 1. Check PHP extensions
echo "<h3>1. PHP Extensions</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "GD Extension: " . (extension_loaded('gd') ? '✅ Installed' : '❌ NOT installed') . "<br>";
echo "Imagick Extension: " . (extension_loaded('imagick') ? '✅ Installed' : '❌ NOT installed') . "<br>";
if (!extension_loaded('gd') && !extension_loaded('imagick')) {
    echo "<br><strong style='color:orange'>⚠️ GD dan Imagick tidak tersedia. Foto akan disimpan tanpa kompresi (fallback mode).</strong><br>";
}

// 2. Check storage directories
echo "<h3>2. Storage Directories</h3>";
$storagePath = storage_path('app/public');
echo "Storage path: {$storagePath}<br>";
echo "Exists: " . (file_exists($storagePath) ? '✅ Yes' : '❌ No') . "<br>";
echo "Writable: " . (is_writable($storagePath) ? '✅ Yes' : '❌ No') . "<br>";

$journalPath = storage_path('app/public/journals');
echo "<br>Journals path: {$journalPath}<br>";
if (!file_exists($journalPath)) {
    mkdir($journalPath, 0775, true);
    echo "Created: ✅ (baru dibuat)<br>";
} else {
    echo "Exists: ✅ Yes<br>";
}
echo "Writable: " . (is_writable($journalPath) ? '✅ Yes' : '❌ No') . "<br>";

$attendancePath = storage_path('app/public/attendance');
if (!file_exists($attendancePath)) {
    mkdir($attendancePath, 0775, true);
    echo "<br>Attendance path created: ✅<br>";
}

// 3. Check storage link
echo "<h3>3. Storage Symlink</h3>";
$publicStoragePath = public_path('storage');
if (file_exists($publicStoragePath)) {
    if (is_link($publicStoragePath)) {
        echo "Symlink: ✅ Exists (linked to " . readlink($publicStoragePath) . ")<br>";
    } else {
        echo "Path exists but is NOT a symlink: ⚠️<br>";
        echo "This is a regular directory. On shared hosting, this is OK if files are stored here.<br>";
    }
} else {
    echo "Symlink: ❌ NOT exists<br>";
    echo "Trying to create...<br>";
    try {
        Artisan::call('storage:link');
        echo "✅ Storage link created!<br>";
    } catch (\Throwable $e) {
        echo "❌ Failed: " . $e->getMessage() . "<br>";
        echo "<br><strong>Manual fix for shared hosting:</strong><br>";
        echo "Create folder <code>public/storage</code> and copy/move contents from <code>storage/app/public/</code> into it.<br>";
        echo "OR ask your hosting provider to enable symlinks.<br>";
    }
}

// 4. Test write
echo "<h3>4. Write Test</h3>";
try {
    $testFile = 'test_' . time() . '.txt';
    Storage::disk('public')->put($testFile, 'Hello from fix-storage.php');
    $url = Storage::disk('public')->url($testFile);
    echo "Write test: ✅ Success<br>";
    echo "File URL: <a href='{$url}' target='_blank'>{$url}</a><br>";
    
    // Check if URL is accessible
    echo "Checking accessibility...<br>";
    if (file_exists(public_path("storage/{$testFile}"))) {
        echo "File accessible via public/storage: ✅<br>";
    } else {
        echo "File NOT accessible via public/storage: ❌<br>";
        echo "<strong>The storage link is broken or missing.</strong><br>";
    }
    
    // Clean up
    Storage::disk('public')->delete($testFile);
    echo "Test file cleaned up: ✅<br>";
} catch (\Throwable $e) {
    echo "Write test: ❌ Failed - " . $e->getMessage() . "<br>";
}

// 5. Check .env
echo "<h3>5. Environment</h3>";
echo "FILESYSTEM_DISK: " . config('filesystems.default') . "<br>";
echo "APP_URL: " . config('app.url') . "<br>";

echo "<br><hr>";
echo "<strong style='color:red'>⚠️ HAPUS FILE INI (fix-storage.php) DARI SERVER SETELAH SELESAI!</strong>";
