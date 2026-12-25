<?php

$captureFile = getenv('FARAZSMS_CAPTURE_FILE') ?: sys_get_temp_dir() . '/farazsms-capture.json';

$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_')) {
        $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
        $headers[$name] = $value;
    }
}

if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
}

$payload = [
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'headers' => $headers,
    'body' => file_get_contents('php://input'),
];

file_put_contents($captureFile, json_encode($payload));

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'message' => '',
    'data' => [
        'id' => 1,
        'type' => 'simple',
        'status' => 'in-queue',
    ],
]);
