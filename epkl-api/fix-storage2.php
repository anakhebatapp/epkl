<?php
/**
 * Diagnosa dan perbaiki storage symlink.
 * Upload ke root Laravel, akses via browser, lalu HAPUS!
 */

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "<h2>🔍 Storage Link Deep Diagnostic</h2>";

// 1. Where is the document root?
echo "<h3>1. Server Info</h3>";
echo "Document Root: <b>" . $_SERVER['DOCUMENT_ROOT'] . "</b><br>";
echo "Script filename: " . $_SERVER['SCRIPT_FILENAME'] . "<br>";
echo "Laravel base_path: " . base_path() . "<br>";
echo "Laravel public_path: " . public_path() . "<br>";
echo "Laravel storage_path: " . storage_path('app/public') . "<br>";

// 2. Check the actual file
echo "<h3>2. Check Actual Photo File</h3>";
$testFile = 'journals/11/2026-04-30_153154_69f3137a9b9db.webp';
$fullPath = storage_path('app/public/' . $testFile);
echo "Looking for: <code>{$fullPath}</code><br>";
echo "File exists: " . (file_exists($fullPath) ? '✅ YES (' . filesize($fullPath) . ' bytes)' : '❌ NO') . "<br>";

// List what's in journals dir
$journalDir = storage_path('app/public/journals');
if (is_dir($journalDir)) {
    echo "<br>Contents of journals dir:<br>";
    $dirs = scandir($journalDir);
    foreach ($dirs as $d) {
        if ($d === '.' || $d === '..') continue;
        $subDir = $journalDir . '/' . $d;
        if (is_dir($subDir)) {
            $files = scandir($subDir);
            $fileCount = count($files) - 2;
            echo "  📁 {$d}/ ({$fileCount} files)<br>";
            foreach ($files as $f) {
                if ($f === '.' || $f === '..') continue;
                echo "    📄 {$f} (" . filesize($subDir.'/'.$f) . " bytes)<br>";
            }
        }
    }
}

// 3. Check symlink
echo "<h3>3. Symlink Check</h3>";
$publicStorage = public_path('storage');
echo "Expected symlink at: <code>{$publicStorage}</code><br>";

if (file_exists($publicStorage)) {
    if (is_link($publicStorage)) {
        $target = readlink($publicStorage);
        echo "Is symlink: ✅ Yes<br>";
        echo "Points to: <code>{$target}</code><br>";
        echo "Target exists: " . (file_exists($target) ? '✅ Yes' : '❌ No') . "<br>";
        
        // Check if we can access the journal file through symlink
        $viaSymlink = $publicStorage . '/' . $testFile;
        echo "File via symlink: " . (file_exists($viaSymlink) ? '✅ Accessible' : '❌ NOT accessible') . "<br>";
    } else {
        echo "Is symlink: ❌ No (it's a regular directory)<br>";
        $viaDir = $publicStorage . '/' . $testFile;
        echo "File in directory: " . (file_exists($viaDir) ? '✅ Found' : '❌ NOT found') . "<br>";
    }
} else {
    echo "Symlink: ❌ Does not exist<br>";
}

// 4. Check document root vs public_path
echo "<h3>4. Path Analysis</h3>";
$docRoot = $_SERVER['DOCUMENT_ROOT'];
$pubPath = public_path();

if ($docRoot === $pubPath) {
    echo "✅ Document root matches public_path<br>";
} else {
    echo "⚠️ Document root and public_path are DIFFERENT!<br>";
    echo "Document root: <code>{$docRoot}</code><br>";
    echo "Public path: <code>{$pubPath}</code><br>";
    echo "<br>This is common on shared hosting. The symlink needs to be in the DOCUMENT ROOT, not public_path.<br>";
    
    // Try to create symlink in document root
    $docRootStorage = $docRoot . '/storage';
    echo "<br>Checking document root storage: <code>{$docRootStorage}</code><br>";
    
    if (file_exists($docRootStorage)) {
        if (is_link($docRootStorage)) {
            echo "Already a symlink, pointing to: " . readlink($docRootStorage) . "<br>";
        } else {
            echo "Exists as regular directory<br>";
        }
    } else {
        echo "Does not exist. Creating symlink...<br>";
        $storagePath = storage_path('app/public');
        
        if (@symlink($storagePath, $docRootStorage)) {
            echo "✅ Symlink created: {$docRootStorage} -> {$storagePath}<br>";
        } else {
            echo "❌ Cannot create symlink (host may not allow).<br>";
            echo "<br><b>Alternative: Copy files manually</b><br>";
            echo "Create folder: <code>{$docRootStorage}/journals</code><br>";
            echo "Then copy contents from: <code>{$storagePath}/journals</code><br>";
        }
    }
}

// 5. Direct URL test
echo "<h3>5. Direct URL Test</h3>";
$appUrl = config('app.url');
$storageUrl = $appUrl . '/storage/' . $testFile;
echo "Photo URL would be: <a href='{$storageUrl}' target='_blank'>{$storageUrl}</a><br>";
echo "Try clicking the link above to verify.<br>";

echo "<br><hr>";
echo "<strong style='color:red'>⚠️ HAPUS FILE INI DARI SERVER SETELAH SELESAI!</strong>";
