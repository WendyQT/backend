<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$dbname = 'sendik';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Koneksi gagal: " . $e->getMessage()
    ]);
    exit();
}

// Ambil data dari request
$rawData = file_get_contents("php://input");
$data = json_decode($rawData);

// Debug log
error_log("Received data: " . $rawData);

// Validasi data
if (!$data) {
    http_response_code(400);
    echo json_encode([
        "success" => false, 
        "message" => "Data tidak valid. Raw: " . $rawData
    ]);
    exit();
}

if (!isset($data->id) || !isset($data->status)) {
    http_response_code(400);
    echo json_encode([
        "success" => false, 
        "message" => "ID dan status harus diisi"
    ]);
    exit();
}

try {
    // Mulai transaction
    $db->beginTransaction();
    
    // Cek apakah data dengan ID tersebut ada
    $checkStmt = $db->prepare("SELECT * FROM cuti WHERE id = :id");
    $checkStmt->bindParam(":id", $data->id);
    $checkStmt->execute();
    $existingData = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$existingData) {
        throw new Exception("Data dengan ID " . $data->id . " tidak ditemukan");
    }
    
    // Update status utama
    $updateStmt = $db->prepare("UPDATE cuti SET status = :status WHERE id = :id");
    $updateStmt->bindParam(":status", $data->status);
    $updateStmt->bindParam(":id", $data->id);
    $updateStmt->execute();
    
    // Update field tambahan jika ada
    if (isset($data->catatan_supervisor) && !empty($data->catatan_supervisor)) {
        $stmt2 = $db->prepare("UPDATE cuti SET catatan_supervisor = :catatan WHERE id = :id");
        $stmt2->bindParam(":catatan", $data->catatan_supervisor);
        $stmt2->bindParam(":id", $data->id);
        $stmt2->execute();
    }
    
    if (isset($data->disposisi_pimpinan) && !empty($data->disposisi_pimpinan)) {
        $stmt3 = $db->prepare("UPDATE cuti SET disposisi_pimpinan = :disposisi WHERE id = :id");
        $stmt3->bindParam(":disposisi", $data->disposisi_pimpinan);
        $stmt3->bindParam(":id", $data->id);
        $stmt3->execute();
    }
    
    if (isset($data->admin_name)) {
        $stmt4 = $db->prepare("UPDATE cuti SET admin_name = :admin_name WHERE id = :id");
        $stmt4->bindParam(":admin_name", $data->admin_name);
        $stmt4->bindParam(":id", $data->id);
        $stmt4->execute();
    }
    
    // Tambahkan approved_by dan approved_at jika status disetujui
    if ($data->status === 'disetujui') {
        // Cek apakah kolom approved_by ada
        $checkColumns = $db->query("SHOW COLUMNS FROM cuti LIKE 'approved_by'");
        if ($checkColumns->rowCount() > 0) {
            $stmt5 = $db->prepare("UPDATE cuti SET approved_by = :approved_by, approved_at = NOW() WHERE id = :id");
            $stmt5->bindParam(":approved_by", $data->admin_name);
            $stmt5->bindParam(":id", $data->id);
            $stmt5->execute();
        }
    }
    
    // Update updated_at
    $checkColumns = $db->query("SHOW COLUMNS FROM cuti LIKE 'updated_at'");
    if ($checkColumns->rowCount() > 0) {
        $stmt6 = $db->prepare("UPDATE cuti SET updated_at = NOW() WHERE id = :id");
        $stmt6->bindParam(":id", $data->id);
        $stmt6->execute();
    }
    
    // Commit transaction
    $db->commit();
    
    // Ambil data terbaru
    $selectStmt = $db->prepare("SELECT * FROM cuti WHERE id = :id");
    $selectStmt->bindParam(":id", $data->id);
    $selectStmt->execute();
    $updatedData = $selectStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        "success" => true, 
        "message" => "Status berhasil diperbarui menjadi: " . $data->status,
        "data" => $updatedData
    ]);
    
} catch(Exception $e) {
    // Rollback jika ada error
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error: " . $e->getMessage()
    ]);
    exit();
}
?>