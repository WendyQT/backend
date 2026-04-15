<?php
// historybarang.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = "localhost";
$username = "root";
$password = "";
$database = "sendik";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

// Set charset
$conn->set_charset("utf8");

// Ambil parameter filter dari URL
$diajukanoleh = isset($_GET['diajukanoleh']) ? $_GET['diajukanoleh'] : ''; // PARAMETER BARU UNTUK FILTER NAMA
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : '';
$filter_tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query dengan filter
$sql = "SELECT 
            p.*,
            DATE_FORMAT(p.created_at, '%d-%m-%Y %H:%i') as tanggal_buat,
            DATE_FORMAT(p.disetujui_pada, '%d-%m-%Y %H:%i') as waktu_setuju,
            DATE_FORMAT(p.diterima_pada, '%d-%m-%Y %H:%i') as waktu_terima,
            DATEDIFF(NOW(), p.created_at) as hari_terlewat
        FROM permohonan p 
        WHERE 1=1";

// FILTER BERDASARKAN NAMA PENGAJU (BARU)
if (!empty($diajukanoleh)) {
    $sql .= " AND p.diajukanoleh = '" . $conn->real_escape_string($diajukanoleh) . "'";
}

// Filter status
if (!empty($filter_status) && $filter_status !== 'semua') {
    $sql .= " AND p.status = '" . $conn->real_escape_string($filter_status) . "'";
}

// Filter tanggal
if (!empty($filter_tanggal_awal)) {
    $sql .= " AND DATE(p.created_at) >= '" . $conn->real_escape_string($filter_tanggal_awal) . "'";
}
if (!empty($filter_tanggal_akhir)) {
    $sql .= " AND DATE(p.created_at) <= '" . $conn->real_escape_string($filter_tanggal_akhir) . "'";
}

// Search
if (!empty($search)) {
    $sql .= " AND (p.tempat LIKE '%" . $conn->real_escape_string($search) . "%' 
              OR p.jenis_permohonan LIKE '%" . $conn->real_escape_string($search) . "%'
              OR p.diajukanoleh LIKE '%" . $conn->real_escape_string($search) . "%'
              OR p.keterangan LIKE '%" . $conn->real_escape_string($search) . "%')";
}

$sql .= " ORDER BY p.created_at DESC, p.id DESC";

// Debug log
error_log("SQL Query: " . $sql);

$result = $conn->query($sql);

$response = ["success" => true, "data" => []];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $response["data"][] = $row;
    }
    $response["total"] = $result->num_rows;
    $response["message"] = "Menampilkan " . $result->num_rows . " data";
} else {
    $response["message"] = "Tidak ada data history";
    $response["total"] = 0;
}

// Get statistics (dengan filter yang sama)
$stats_sql = "SELECT 
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
    SUM(CASE WHEN status = 'diterima' THEN 1 ELSE 0 END) as diterima
FROM permohonan p WHERE 1=1";

// Terapkan filter yang sama untuk statistik
if (!empty($diajukanoleh)) {
    $stats_sql .= " AND p.diajukanoleh = '" . $conn->real_escape_string($diajukanoleh) . "'";
}
if (!empty($filter_status) && $filter_status !== 'semua') {
    $stats_sql .= " AND p.status = '" . $conn->real_escape_string($filter_status) . "'";
}
if (!empty($filter_tanggal_awal)) {
    $stats_sql .= " AND DATE(p.created_at) >= '" . $conn->real_escape_string($filter_tanggal_awal) . "'";
}
if (!empty($filter_tanggal_akhir)) {
    $stats_sql .= " AND DATE(p.created_at) <= '" . $conn->real_escape_string($filter_tanggal_akhir) . "'";
}
if (!empty($search)) {
    $stats_sql .= " AND (p.tempat LIKE '%" . $conn->real_escape_string($search) . "%' 
                  OR p.jenis_permohonan LIKE '%" . $conn->real_escape_string($search) . "%'
                  OR p.diajukanoleh LIKE '%" . $conn->real_escape_string($search) . "%')";
}

$stats_result = $conn->query($stats_sql);

$response["statistics"] = [
    'pending' => 0,
    'diproses' => 0,
    'disetujui' => 0,
    'ditolak' => 0,
    'diterima' => 0
];

if ($stats_result && $stats_result->num_rows > 0) {
    $stats = $stats_result->fetch_assoc();
    foreach ($response["statistics"] as $key => $value) {
        $response["statistics"][$key] = [
            'jumlah' => isset($stats[$key]) ? (int)$stats[$key] : 0
        ];
    }
}

// Tambahkan informasi filter yang digunakan
$response["filters_applied"] = [
    'diajukanoleh' => $diajukanoleh,
    'status' => $filter_status,
    'tanggal_awal' => $filter_tanggal_awal,
    'tanggal_akhir' => $filter_tanggal_akhir,
    'search' => $search
];

echo json_encode($response);
$conn->close();
?>