<?php
// up_permohonankar.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Koneksi ke database
$host = 'localhost';
$dbname = 'sendik';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("set names utf8");
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(array(
        "success" => false,
        "message" => "Koneksi database gagal: " . $e->getMessage()
    ));
    exit();
}

// Baca input JSON
$inputJSON = file_get_contents("php://input");
$data = json_decode($inputJSON);

// Log untuk debugging
error_log("Received data: " . $inputJSON);

// Validasi data
if (!$data) {
    http_response_code(400);
    echo json_encode(array(
        "success" => false,
        "message" => "Invalid JSON data"
    ));
    exit();
}

if (
    !empty($data->id) &&
    !empty($data->tempat) &&
    !empty($data->jenis_permohonan) &&
    !empty($data->jumlah) &&
    !empty($data->diajukanoleh)
) {
    try {
        // Cek apakah data dengan ID tersebut ada dan statusnya masih 'pending'
        $checkQuery = "SELECT id, status FROM permohonan WHERE id = :id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(":id", $data->id);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() == 0) {
            http_response_code(404);
            echo json_encode(array(
                "success" => false,
                "message" => "Data tidak ditemukan"
            ));
            exit();
        }
        
        $existingData = $checkStmt->fetch(PDO::FETCH_ASSOC);
        if ($existingData['status'] !== 'pending') {
            http_response_code(400);
            echo json_encode(array(
                "success" => false,
                "message" => "Data hanya bisa diedit jika status masih 'Menunggu'"
            ));
            exit();
        }
        
        // Update data
        $query = "UPDATE permohonan 
                  SET tempat = :tempat, 
                      jenis_permohonan = :jenis_permohonan, 
                      jumlah = :jumlah, 
                      diajukanoleh = :diajukanoleh, 
                      keterangan = :keterangan 
                  WHERE id = :id AND status = 'pending'";
        
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":id", $data->id);
        $stmt->bindParam(":tempat", $data->tempat);
        $stmt->bindParam(":jenis_permohonan", $data->jenis_permohonan);
        $stmt->bindParam(":jumlah", $data->jumlah);
        $stmt->bindParam(":diajukanoleh", $data->diajukanoleh);
        $stmt->bindParam(":keterangan", $data->keterangan);
        
        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "Data berhasil diperbarui.",
                    "affected_rows" => $stmt->rowCount()
                ));
            } else {
                http_response_code(200);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Tidak ada perubahan data atau data sudah diproses."
                ));
            }
        } else {
            http_response_code(503);
            echo json_encode(array(
                "success" => false,
                "message" => "Gagal memperbarui data."
            ));
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(array(
            "success" => false,
            "message" => "Database error: " . $e->getMessage()
        ));
    }
} else {
    http_response_code(400);
    echo json_encode(array(
        "success" => false,
        "message" => "Data tidak lengkap. Pastikan id, tempat, jenis_permohonan, jumlah, dan diajukanoleh diisi."
    ));
}
?>