<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$host = 'localhost';
$dbname = 'sendik';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(["success" => false, "message" => "Koneksi gagal"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

$query = "UPDATE cuti SET 
          status = :status,
          catatan_supervisor = :catatan_supervisor,
          disposisi_pimpinan = :disposisi_pimpinan,
          admin_name = :admin_name
          WHERE id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(":id", $data->id);
$stmt->bindParam(":status", $data->status);
$stmt->bindParam(":catatan_supervisor", $data->catatan_supervisor);
$stmt->bindParam(":disposisi_pimpinan", $data->disposisi_pimpinan);
$stmt->bindParam(":admin_name", $data->admin_name);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Status berhasil diperbarui"]);
} else {
    echo json_encode(["success" => false, "message" => "Gagal memperbarui status"]);
}
?>