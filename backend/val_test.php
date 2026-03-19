<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$validator = \Illuminate\Support\Facades\Validator::make(
    ['name' => 'bultang', 'type' => 'Futsal', 'harga' => '50000', 'image' => ''],
    [
        'name' => 'required|string',
        'type' => 'required|string',
        'harga' => 'required|numeric'
    ]
);

if ($validator->fails()) {
    echo "Fails:\n";
    print_r($validator->errors()->toArray());
} else {
    echo "Passes!";
}
