<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::where('is_admin', true)->first();
if (!$user) {
    echo "No admin found.\n";
    exit;
}
$token = $user->createToken('test')->plainTextToken;
echo $token;
