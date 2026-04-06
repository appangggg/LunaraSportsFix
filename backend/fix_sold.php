<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$products = \App\Models\Product::all();
foreach($products as $p) {
    if ($p->sold == 0) {
        $p->sold = rand(10, 500);
        $p->save();
    }
}
echo "Sold values updated.";
