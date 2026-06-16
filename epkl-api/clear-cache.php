<?php
/**
 * Script untuk membersihkan semua cache Laravel di Shared Hosting
 */

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

echo "<h2>🧹 Membersihkan Cache Server...</h2>";

try {
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    echo "✅ Route cache cleared!<br>";
    
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    echo "✅ Config cache cleared!<br>";
    
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    echo "✅ Application cache cleared!<br>";

    \Illuminate\Support\Facades\Artisan::call('view:clear');
    echo "✅ View cache cleared!<br>";

    echo "<h3>🎉 Server sudah segar kembali!</h3>";
    echo "Silakan kembali ke aplikasi Anda dan Refresh halaman.";
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<br><br><strong style='color:red'>⚠️ HAPUS FILE INI DARI SERVER SETELAH SELESAI!</strong>";
