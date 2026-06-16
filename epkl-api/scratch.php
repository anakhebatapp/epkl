<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$u = App\Models\User::where('role', 'admin')->first();
if (!$u) {
    echo "No admin found.\n";
    exit;
}

$ids = $u->getAccessibleStudentIds();
echo "Admin ID: " . $u->id . "\n";
echo "Count of accessible students: " . count($ids) . "\n";
echo "First 5 IDs: " . implode(', ', array_slice($ids, 0, 5)) . "\n";

$students = App\Models\User::siswa()->whereIn('id', $ids)->paginate(20);
echo "Paginated students count: " . $students->count() . "\n";

$request = request();
$request->merge(['month' => 4, 'year' => 2026]);
$request->setUserResolver(function() use ($u) { return $u; });

$controller = app()->make(App\Http\Controllers\Api\JournalController::class);
$response = $controller->monthlyGrid($request);
echo "\nMonthlyGrid Grid Items Count: " . count(json_decode($response->getContent(), true)['data']['grid']) . "\n";
