<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include "koneksi.php";
include "config.php";

$result = mysqli_query(
  $conn,
  "SELECT * FROM cuti ORDER BY created_at DESC"
);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);
