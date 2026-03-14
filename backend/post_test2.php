<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::where('email', 'admin@lunara.com')->first();
$token = $user->createToken('test')->plainTextToken;
echo "TOKEN: " . $token . "\n";

$url = 'http://localhost:8000/api/admin/courts';
$data = ['name' => 'bultang', 'type' => 'Futsal', 'harga' => 50000, 'image' => ''];
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\nAccept: application/json\r\nAuthorization: Bearer $token\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true,
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
echo "RESULT: " . $result . "\n";
