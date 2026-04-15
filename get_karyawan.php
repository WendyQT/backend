<?php
// Enable error logging to file
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/sendik/php_errors.log');
error_reporting(E_ALL);

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'sendik'; // GANTI DENGAN NAMA DATABASE ANDA

// Function to send JSON response
function sendResponse($status, $message, $data = null) {
    $response = ['status' => $status, 'message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit();
}

try {
    // Check if database exists
    $conn = new mysqli($host, $user, $pass);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Check if database exists
    $dbCheck = $conn->query("SHOW DATABASES LIKE '$dbname'");
    if ($dbCheck->num_rows == 0) {
        throw new Exception("Database '$dbname' does not exist. Please create it first.");
    }
    
    // Select database
    $conn->select_db($dbname);
    
    // Check if table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'karyawan'");
    if ($tableCheck->num_rows == 0) {
        throw new Exception("Table 'karyawan' does not exist. Please create it first.");
    }
    
    // Set charset
    $conn->set_charset("utf8");
    
    // Query data
    $sql = "SELECT id, nama, nip, usertype, jabatan, pos FROM karyawan ORDER BY usertype DESC, nama ASC";
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $karyawan = [];
    while ($row = $result->fetch_assoc()) {
        $karyawan[] = $row;
    }
    
    // Return data
    echo json_encode($karyawan);
    
} catch (Exception $e) {
    http_response_code(400);
    sendResponse('error', $e->getMessage());
} finally {
    if (isset($conn) && $conn) {
        $conn->close();
    }
}
?>