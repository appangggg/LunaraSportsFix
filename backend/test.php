<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$venue = \App\Models\Venue::first();
if (!$venue) {
    echo "No venue found.\n";
    exit;
}

try {
    \App\Models\Court::create([
        'venue_id' => $venue->id,
        'name' => 'bultang',
        'type' => 'Futsal',
        'harga' => 50000,
        'image' => ''
    ]);
    echo "SUCCESS\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
