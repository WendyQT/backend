<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

include 'config.php';

$response = ['success' => false, 'data' => [], 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $karyawan_id = isset($_GET['karyawan_id']) ? intval($_GET['karyawan_id']) : 0;
    $tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
    
    if ($karyawan_id <= 0) {
        $response['message'] = 'ID Karyawan tidak valid';
        echo json_encode($response);
        exit;
    }
    
    // Ambil semua cuti yang sudah disetujui di tahun tersebut
    $sql = "SELECT * FROM cuti 
            WHERE karyawan_id = ? 
            AND periode_tahun = ? 
            AND status = 'approved'
            ORDER BY tanggal_mulai DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $karyawan_id, $tahun);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cutiList = [];
    $totalHari = 0;
    
    while ($row = $result->fetch_assoc()) {
        $cutiList[] = $row;
        $totalHari += intval($row['jumlah_hari']);
    }
    
    $response['success'] = true;
    $response['data'] = $cutiList;
    $response['total_used'] = $totalHari;
    
    $stmt->close();
    $conn->close();
}

echo json_encode($response);
?>