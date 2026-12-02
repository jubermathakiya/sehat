<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = $argv[1] ?? 'storage/app/public/tenants/3/medicine-bills/4SwqOE6wgGEM8rDfnSFARwDcG0k1RGfB4Z2oxN3T.jpg';
$file = new Illuminate\Http\UploadedFile(base_path($path), basename($path), 'image/jpeg', null, true);
$result = app(App\Services\Tenant\Medicine\BillExtractionService::class)->extract($file);
echo "SUPPLIER: ".($result['supplier']['name'] ?? '-')."\n";
echo "GST: ".($result['supplier']['gst_number'] ?? '-')." | MOB: ".($result['supplier']['mobile'] ?? '-')."\n";
echo "INV: ".($result['invoice']['invoice_number'] ?? '-')." | DATE: ".($result['invoice']['invoice_date'] ?? '-')."\n";
echo "CUSTOMER: ".($result['invoice']['customer_name'] ?? '-')."\n";
echo "SUB: ".($result['invoice']['subtotal'] ?? 0)." GST: ".($result['invoice']['gst_amount'] ?? 0)." TOTAL: ".($result['invoice']['grand_total'] ?? 0)."\n";
echo "ITEMS: ".count($result['items'])."\n";
foreach ($result['items'] as $item) {
  echo sprintf("  #%s | %-28s | batch=%-12s | exp=%s | qty=%s | rate=%s | amt=%s\n", $item['serial_number'], mb_substr($item['medicine_name'],0,28), $item['batch_number'] ?? '-', $item['expiry_date'] ?? '-', $item['quantity'], $item['purchase_rate'], $item['line_amount']);
}
