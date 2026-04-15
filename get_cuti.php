<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$host = 'localhost';
$dbname = 'sendik';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(["success" => false, "message" => "Koneksi gagal: " . $e->getMessage()]);
    exit();
}

// Ambil parameter dengan nilai default yang aman
$status = isset($_GET['status']) && $_GET['status'] != '' ? $_GET['status'] : 'semua';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : '';
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : '';

// Query dasar
$query = "SELECT * FROM cuti WHERE 1=1";
$params = [];

// Filter status (pastikan nilai status yang dikirim valid)
if ($status !== 'semua') {
    $query .= " AND status = :status";
    $params[':status'] = $status;
}

// Filter search
if (!empty($search)) {
    $query .= " AND (nama LIKE :search OR nip LIKE :search OR jabatan LIKE :search)";
    $params[':search'] = "%$search%";
}

// Filter tanggal
if (!empty($tanggal_awal) && !empty($tanggal_akhir)) {
    $query .= " AND DATE(created_at) BETWEEN :awal AND :akhir";
    $params[':awal'] = $tanggal_awal;
    $params[':akhir'] = $tanggal_akhir;
}

// Urutkan berdasarkan tanggal dibuat terbaru
$query .= " ORDER BY created_at DESC";

// Eksekusi query
$stmt = $db->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kirim response dengan data
echo json_encode([
    "success" => true, 
    "data" => $data,
    "total" => count($data),
    "filter" => [
        "status" => $status,
        "search" => $search,
        "tanggal_awal" => $tanggal_awal,
        "tanggal_akhir" => $tanggal_akhir
    ]
]);
?>