<?php
header("Content-Type: application/json");
include "koneksi.php";
include "config.php";

$id = $GET['id'] ?? '';

if ($id == '') {
    echo json_encode([
        "status" => "error",
        "message" => "ID tidak ditemukan"
    ]);
    exit;
}

$query = "SELECT * FROM cuti WHERE id = '$id' ORDER BY id DESC";
$result = mysqli_query($conn, $query);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "data" => $data
]);
