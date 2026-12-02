<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$dbs = ['doctor_customer_001', 'doctor_customer_002', 'doctor_customer_003'];

foreach ($dbs as $db) {
    echo "=== {$db} ===\n";
    config(['database.connections.tenant.database' => $db]);
    Illuminate\Support\Facades\DB::purge('tenant');
    Illuminate\Support\Facades\DB::reconnect('tenant');

    $exit = Illuminate\Support\Facades\Artisan::call('migrate', [
        '--database' => 'tenant',
        '--path' => 'database/migrations/tenant',
        '--force' => true,
    ]);

    echo Illuminate\Support\Facades\Artisan::output();
    echo "exit={$exit}\n";
}
