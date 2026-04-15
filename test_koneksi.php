<?php
header('Content-Type: application/json');

$response = [];

// Test 1: PHP berjalan
$response['php'] = 'OK';

// Test 2: Koneksi database
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'sendik';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    $response['database'] = 'ERROR: ' . $conn->connect_error;
    $response['suggestion'] = 'Database "' . $dbname . '" not found. Create it first.';
} else {
    $response['database'] = 'Connected to: ' . $dbname;
    
    // Test 3: Cek tabel
    $result = $conn->query("SHOW TABLES LIKE 'karyawan'");
    if ($result->num_rows > 0) {
        $response['table'] = 'Table "karyawan" exists';
        
        // Test 4: Jumlah data
        $result = $conn->query("SELECT COUNT(*) as total FROM karyawan");
        $row = $result->fetch_assoc();
        $response['data_count'] = $row['total'] . ' records found';
    } else {
        $response['table'] = 'ERROR: Table "karyawan" not found';
        $response['suggestion'] = 'Create table karyawan first';
    }
    
    $conn->close();
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>