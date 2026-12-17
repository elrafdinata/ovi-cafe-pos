<?php
/** Langkah 22 (sekali jalan, aman diulang): selesaikan pesanan lama yang sudah lunas tetapi masih Aktif. */
require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$list = App\Models\Order::where('payment_status', 'PAID')->whereIn('status', ['CONFIRMED', 'PREPARING', 'READY'])->get();
foreach ($list as $o) {
    $o->selesaikanOtomatis();
}
echo 'selesaikan-lunas: ' . $list->count() . " pesanan diselesaikan\n";
