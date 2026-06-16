<?php
/**
 * Hapus .htaccess yang error di folder storage.
 * Upload ke root, akses via browser, lalu HAPUS!
 */
$htaccess = __DIR__ . '/storage/.htaccess';
if (file_exists($htaccess)) {
    unlink($htaccess);
    echo "✅ storage/.htaccess berhasil dihapus<br>";
} else {
    echo "File tidak ditemukan, sudah bersih.<br>";
}
echo "<br><strong style='color:red'>HAPUS FILE INI DARI SERVER!</strong>";
