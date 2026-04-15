<?php
$url = 'http://localhost:8000/api/admin/courts';
$data = ['name' => 'bultang', 'type' => 'Futsal', 'harga' => 50000, 'image' => ''];
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\nAccept: application/json\r\nAuthorization: Bearer 90|0D2OMoq5HpjQLxsoIwvBz9Tk501pz4XKARRgsxW60981a46a\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true,
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
echo $result;
