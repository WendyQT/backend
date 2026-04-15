<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$host = "localhost";
$username = "root";
$password = "";
$database = "sendik";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Database connection failed"]));
}

$sql = "SELECT * FROM permohonan ORDER BY created_at DESC, id DESC";
$result = $conn->query($sql);

$response = ["success" => true, "data" => []];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $response["data"][] = $row;
    }
} else {
    $response["message"] = "Tidak ada data permohonan";
}

echo json_encode($response);
$conn->close();
?>