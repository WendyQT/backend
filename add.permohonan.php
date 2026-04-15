<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'sendik';
$username = 'root';
$password = '';

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal: ' . $e->getMessage()
    ]);
    exit();
}

// Get POST data
$inputData = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (strpos($contentType, 'application/json') !== false) {
    $jsonInput = file_get_contents('php://input');
    $inputData = json_decode($jsonInput, true);
} else {
    $inputData = $_POST;
}

// Validate required fields
if (empty($inputData)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tidak ada data yang diterima'
    ]);
    exit();
}

// Extract and sanitize data (sesuai struktur tabel)
$tempat = trim($inputData['tempat'] ?? '');
$jenis_permohonan = trim($inputData['jenis_permohonan'] ?? '');
$jumlah = isset($inputData['jumlah']) ? intval($inputData['jumlah']) : 0;
$keterangan = trim($inputData['keterangan'] ?? '');
$diajukanoleh = trim($inputData['diajukanoleh'] ?? '');
$tanggal = $inputData['tanggal'] ?? date('Y-m-d');

// Validate required data
$validationErrors = [];

if (empty($tempat)) {
    $validationErrors[] = "Tempat/Lokasi harus diisi";
}

if (empty($jenis_permohonan)) {
    $validationErrors[] = "Jenis permohonan harus diisi";
}

if ($jumlah <= 0) {
    $validationErrors[] = "Jumlah harus lebih dari 0";
}

if (empty($diajukanoleh)) {
    $validationErrors[] = "Nama pengaju harus diisi";
}

if (empty($tanggal)) {
    $validationErrors[] = "Tanggal harus diisi";
}

if (!empty($validationErrors)) {
    echo json_encode([
        'success' => false,
        'message' => implode(', ', $validationErrors),
        'errors' => $validationErrors
    ]);
    exit();
}

// Prepare SQL insert statement (sesuai struktur tabel)
$sql = "INSERT INTO permohonan (
    tempat,
    jenis_permohonan,
    jumlah,
    keterangan,
    diajukanoleh,
    tanggal,
    status,
    created_at
) VALUES (
    :tempat,
    :jenis_permohonan,
    :jumlah,
    :keterangan,
    :diajukanoleh,
    :tanggal,
    'pending',
    NOW()
)";

try {
    $stmt = $pdo->prepare($sql);
    
    $params = [
        ':tempat' => $tempat,
        ':jenis_permohonan' => $jenis_permohonan,
        ':jumlah' => $jumlah,
        ':keterangan' => $keterangan,
        ':diajukanoleh' => $diajukanoleh,
        ':tanggal' => $tanggal
    ];
    
    $stmt->execute($params);
    $insertId = $pdo->lastInsertId();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Permohonan berhasil disimpan',
        'data' => [
            'id' => $insertId,
            'tempat' => $tempat,
            'jenis_permohonan' => $jenis_permohonan,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
            'diajukanoleh' => $diajukanoleh,
            'tanggal' => $tanggal,
            'status' => 'pending'
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan data: ' . $e->getMessage()
    ]);
}
?>