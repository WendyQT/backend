<?php
// Matikan error reporting
error_reporting(0);
ini_set('display_errors', 0);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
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
$dbname = 'sendik'; // Ganti dengan nama database Anda

try {
    // Get POST data
    $input = file_get_contents('php://input');
    if (empty($input)) {
        throw new Exception("No data received");
    }
    
    $data = json_decode($input, true);
    if (!$data) {
        throw new Exception("Invalid JSON data: " . json_last_error_msg());
    }
    
    // Validate required fields
    if (empty($data['nama']) || empty($data['nip']) || empty($data['password'])) {
        throw new Exception("Nama, NIP, and Password are required");
    }
    
    // Validasi NIP: harus 8 angka
    $nip = trim($data['nip']);
    if (!preg_match('/^\d{8}$/', $nip)) {
        throw new Exception("NIP harus terdiri dari tepat 8 angka");
    }
    
    // Validasi Password: harus 6 angka
    $password_raw = trim($data['password']);
    if (!preg_match('/^\d{6}$/', $password_raw)) {
        throw new Exception("Password harus terdiri dari tepat 6 angka");
    }
    
    // Create connection
    $conn = new mysqli($host, $user, $pass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
    // Escape data
    $nama = $conn->real_escape_string($data['nama']);
    $usertype = $conn->real_escape_string($data['usertype'] ?? '');
    $jabatan = $conn->real_escape_string($data['jabatan'] ?? '');
    $pos = $conn->real_escape_string($data['pos'] ?? '');
    $password = password_hash($password_raw, PASSWORD_DEFAULT);
    
    // Check if NIP already exists
    $check = $conn->query("SELECT id FROM karyawan WHERE nip = '$nip'");
    if ($check && $check->num_rows > 0) {
        throw new Exception("NIP sudah terdaftar");
    }
    
    // Insert data
    $sql = "INSERT INTO karyawan (nama, nip, password, usertype, jabatan, pos) 
            VALUES ('$nama', '$nip', '$password', '$usertype', '$jabatan', '$pos')";
    
    if ($conn->query($sql)) {
        echo json_encode([
            "status" => "success", 
            "message" => "User added successfully",
            "id" => $conn->insert_id
        ]);
    } else {
        throw new Exception("Insert failed: " . $conn->error);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "status" => "error", 
        "message" => $e->getMessage()
    ]);
} finally {
    if (isset($conn) && $conn) {
        $conn->close();
    }
}
?>