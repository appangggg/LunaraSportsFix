<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$user = App\Models\User::where("role", "admin")->first();
$service = new App\Services\AdminService();
$res = $service->updateProduct($user, 1, ["name" => "Tes", "category" => "Minuman", "price" => 1000, "stock" => 10, "is_rental" => "1"], null);
echo json_encode($res);

