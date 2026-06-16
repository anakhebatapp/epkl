<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Total siswa: " . App\Models\User::siswa()->count() . "\n";
echo "Total siswa active: " . App\Models\User::siswa()->active()->count() . "\n";
