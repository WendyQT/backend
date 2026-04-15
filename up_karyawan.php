<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'sendik'; // Ganti dengan nama database Anda

try {
    $input = file_get_contents('php://input');
    if (empty($input)) {
        throw new Exception("No data received");
    }
    
    $data = json_decode($input, true);
    if (!$data) {
        throw new Exception("Invalid JSON data");
    }
    
    if (empty($data['id'])) {
        throw new Exception("ID is required");
    }
    
    $conn = new mysqli($host, $user, $pass, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
    $id = $conn->real_escape_string($data['id']);
    $nama = $conn->real_escape_string($data['nama']);
    $nip = $conn->real_escape_string($data['nip']);
    $usertype = $conn->real_escape_string($data['usertype']);
    $jabatan = $conn->real_escape_string($data['jabatan'] ?? '');
    $pos = $conn->real_escape_string($data['pos'] ?? '');
    
    $sql = "UPDATE karyawan SET 
            nama = '$nama',
            nip = '$nip',
            usertype = '$usertype',
            jabatan = '$jabatan',
            pos = '$pos'";
    
    // Only update password if provided
    if (!empty($data['password'])) {
        $password = password_hash($data['password'], PASSWORD_DEFAULT);
        $sql .= ", password = '$password'";
    }
    
    $sql .= " WHERE id = '$id'";
    
    if ($conn->query($sql)) {
        echo json_encode([
            "status" => "success", 
            "message" => "User updated successfully"
        ]);
    } else {
        throw new Exception("Update failed: " . $conn->error);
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