<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Debug: Log semua request
file_put_contents('debug_update.log', date('Y-m-d H:i:s') . " - Request started\n", FILE_APPEND);

// Tangani preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    file_put_contents('debug_update.log', "OPTIONS request handled\n", FILE_APPEND);
    exit();
}

// Ambil input JSON
$input = file_get_contents("php://input");
file_put_contents('debug_update.log', "Raw input: " . $input . "\n", FILE_APPEND);

$data = json_decode($input);
file_put_contents('debug_update.log', "Decoded data: " . print_r($data, true) . "\n", FILE_APPEND);

$host = "localhost";
$username = "root";
$password = "";
$database = "sendik";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    $error = "Database connection failed: " . $conn->connect_error;
    file_put_contents('debug_update.log', $error . "\n", FILE_APPEND);
    echo json_encode([
        "success" => false, 
        "message" => $error,
        "timestamp" => date('Y-m-d H:i:s')
    ]);
    exit();
}

// Cek jika data valid
if (!$data) {
    echo json_encode([
        "success" => false, 
        "message" => "No JSON data received",
        "received" => $input
    ]);
    exit();
}

if (!isset($data->id) || !isset($data->status)) {
    echo json_encode([
        "success" => false, 
        "message" => "Missing required fields: id or status",
        "data_received" => $data
    ]);
    exit();
}

$id = intval($data->id);
$status = trim($data->status);

// Validasi status
$allowed_status = ['pending', 'disetujui', 'ditolak', 'diterima', 'diproses'];
if (!in_array($status, $allowed_status)) {
    echo json_encode([
        "success" => false, 
        "message" => "Invalid status value",
        "status_received" => $status,
        "allowed_status" => $allowed_status
    ]);
    exit();
}

// Siapkan query berdasarkan status
if ($status === 'disetujui') {
    $keterangan_admin = isset($data->keterangan_admin) ? $conn->real_escape_string($data->keterangan_admin) : '';
    $disetujui_oleh = isset($data->disetujui_oleh) ? $conn->real_escape_string($data->disetujui_oleh) : '';
    $admin_name = isset($data->admin_name) ? $conn->real_escape_string($data->admin_name) : 'Admin';
    
    $sql = "UPDATE permohonan SET 
            status = ?, 
            keterangan_admin = ?, 
            disetujui_oleh = ?,
            admin_name = ?,
            disetujui_pada = NOW(),
            updated_at = NOW()
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        echo json_encode([
            "success" => false, 
            "message" => "Prepare failed: " . $conn->error,
            "sql" => $sql
        ]);
        exit();
    }
    $stmt->bind_param("ssssi", $status, $keterangan_admin, $disetujui_oleh, $admin_name, $id);
    
} elseif ($status === 'diterima') {
    $diterima_oleh = isset($data->diterima_oleh) ? $conn->real_escape_string($data->diterima_oleh) : '';
    $admin_name = isset($data->admin_name) ? $conn->real_escape_string($data->admin_name) : 'Admin';
    
    $sql = "UPDATE permohonan SET 
            status = ?, 
            diterima_oleh = ?,
            admin_name = ?,
            diterima_pada = NOW(),
            updated_at = NOW()
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $status, $diterima_oleh, $admin_name, $id);
    
} else {
    $keterangan_admin = isset($data->keterangan_admin) ? $conn->real_escape_string($data->keterangan_admin) : '';
    $admin_name = isset($data->admin_name) ? $conn->real_escape_string($data->admin_name) : 'Admin';
    
    $sql = "UPDATE permohonan SET 
            status = ?, 
            keterangan_admin = ?, 
            admin_name = ?,
            updated_at = NOW()
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $status, $keterangan_admin, $admin_name, $id);
}

file_put_contents('debug_update.log', "Executing SQL: " . $sql . "\n", FILE_APPEND);

if ($stmt->execute()) {
    $affected_rows = $stmt->affected_rows;
    file_put_contents('debug_update.log', "Rows affected: " . $affected_rows . "\n", FILE_APPEND);
    
    if ($affected_rows > 0) {
        echo json_encode([
            "success" => true, 
            "message" => "Status berhasil diupdate ke '$status'",
            "rows_affected" => $affected_rows,
            "id" => $id
        ]);
    } else {
        echo json_encode([
            "success" => false, 
            "message" => "Tidak ada baris yang diupdate. ID mungkin tidak ditemukan.",
            "id" => $id,
            "sql" => $sql
        ]);
    }
} else {
    $error = $stmt->error;
    file_put_contents('debug_update.log', "SQL Error: " . $error . "\n", FILE_APPEND);
    echo json_encode([
        "success" => false, 
        "message" => "SQL Error: " . $error,
        "sql" => $sql
    ]);
}

$stmt->close();
$conn->close();

file_put_contents('debug_update.log', date('Y-m-d H:i:s') . " - Request ended\n\n", FILE_APPEND);
?>