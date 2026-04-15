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

// Ambil parameter
$nip = isset($_GET['nip']) ? $_GET['nip'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : 'karyawan';
$status = isset($_GET['status']) && $_GET['status'] != '' ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Validasi NIP
if (empty($nip)) {
    echo json_encode(["success" => false, "message" => "NIP tidak ditemukan"]);
    exit();
}

// Query untuk mengambil data cuti
$query = "SELECT 
            c.*,
            c.status as status_asli
          FROM cuti c 
          WHERE 1=1";

$params = [];

// Filter berdasarkan role
if ($role === 'karyawan') {
    $query .= " AND c.nip = :nip";
    $params[':nip'] = $nip;
}

// Filter status
if (!empty($filter_status) && $filter_status !== 'semua') {
    $sql .= " AND p.status = '" . $conn->real_escape_string($filter_status) . "'";
}

// Filter pencarian
if (!empty($search)) {
    $query .= " AND (c.nama LIKE :search OR c.keperluan LIKE :search OR c.nip LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY c.created_at DESC";

// Eksekusi query
$stmt = $db->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Normalisasi data untuk frontend
$normalizedData = array_map(function($item) {
    // Normalisasi status
    $status = isset($item['status']) ? strtolower(trim($item['status'])) : 'pending';
    
    // Map status ke nilai yang konsisten
    $statusMapping = [
        'approved' => 'disetujui',
        'rejected' => 'ditolak',
        'disetujui' => 'disetujui',
        'ditolak' => 'ditolak',
        'pending' => 'pending',
        'diproses' => 'pending'
    ];
    
    $normalizedStatus = isset($statusMapping[$status]) ? $statusMapping[$status] : 'pending';
    
    return [
        'id' => $item['id'],
        'nip' => $item['nip'],
        'nama' => $item['nama'],
        'jabatan' => $item['jabatan'] ?? '-',
        'unit_kerja' => $item['unit_kerja'] ?? '-',
        'no_telp' => $item['no_telp'] ?? '-',
        'tanggal_mulai' => $item['tanggal_mulai'],
        'tanggal_selesai' => $item['tanggal_selesai'],
        'jumlah_hari' => $item['jumlah_hari'] ?? $item['lama_cuti'] ?? 0,
        'keperluan' => $item['keperluan'] ?? $item['alasan_cuti'] ?? '-',
        'alamat' => $item['alamat'] ?? '-',
        'status' => $normalizedStatus, // Status yang sudah dinormalisasi
        'status_asli' => $item['status'], // Status asli dari database
        'catatan_supervisor' => $item['catatan_supervisor'] ?? '',
        'disposisi_pimpinan' => $item['disposisi_pimpinan'] ?? '',
        'alasan_tolak' => $item['alasan_tolak'] ?? $item['catatan_penolakan'] ?? '',
        'created_at' => $item['created_at'],
        'updated_at' => $item['updated_at'] ?? $item['created_at']
    ];
}, $data);

// Debug: Log query dan parameter (hapus di production)
error_log("Query: " . $query);
error_log("Params: " . json_encode($params));
error_log("Data ditemukan: " . count($normalizedData));
if (count($normalizedData) > 0) {
    error_log("Status pertama: " . $normalizedData[0]['status_asli'] . " -> " . $normalizedData[0]['status']);
}

echo json_encode([
    "success" => true, 
    "data" => $normalizedData,
    "total" => count($normalizedData),
    "debug" => [
        "nip" => $nip,
        "role" => $role,
        "status_filter" => $status,
        "query" => $query
    ]
]);
?>