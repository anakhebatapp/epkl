<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$r=new Illuminate\Http\Request(); 
$r->merge(['month'=>4,'year'=>2026]); 
$u=App\Models\User::find(1); // Assuming admin
$r->setUserResolver(function() use($u){return $u;}); 
$c=new App\Http\Controllers\Api\AttendanceController(); 
$res = $c->monthlyGrid($r)->getData(true);
echo json_encode($res['data']['grid'], JSON_PRETTY_PRINT);
