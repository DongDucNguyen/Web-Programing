<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(306);
$auth = app(App\Services\AuthorizationService::class);

try {
    $auth->ensureAnyRole($user, App\Models\User::availableRoles());
    echo "OK\n";
} catch (\Exception $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
}
