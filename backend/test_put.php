<?php
require "vendor/autoload.php";
$client = new \GuzzleHttp\Client();
try {
    $res = $client->request("PUT", "http://127.0.0.1:8000/api/superadmin/venues/1", [
        "json" => [
            "name" => "Test Venue",
            "kategori" => "Futsal",
            "lokasi" => "Makassar"
        ],
        "headers" => ["Accept" => "application/json"]
    ]);
    echo $res->getBody();
} catch (\Exception $e) {
    echo $e->getMessage() . "\n";
    if (method_exists($e, "getResponse") && $e->getResponse()) {
        echo $e->getResponse()->getBody();
    }
}

