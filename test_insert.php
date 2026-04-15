<?php
header('Content-Type: application/json');

// Log the request
$input = file_get_contents('php://input');
file_put_contents('debug_log.txt', date('Y-m-d H:i:s') . " - Input: " . $input . "\n", FILE_APPEND);

// Return the received data
echo json_encode([
    'success' => true,
    'received_data' => json_decode($input, true),
    'method' => $_SERVER['REQUEST_METHOD']
]);
?>