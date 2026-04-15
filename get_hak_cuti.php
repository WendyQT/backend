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

$karyawan_id = isset($_GET['karyawan_id']) ? intval($_GET['karyawan_id']) : 0;
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

if ($karyawan_id <= 0) {
    echo json_encode(["success" => false, "message" => "ID Karyawan tidak valid"]);
    exit();
}

$query = "SELECT * FROM hak_cuti WHERE karyawan_id = :karyawan_id AND tahun = :tahun";
$stmt = $db->prepare($query);
$stmt->execute([
    ':karyawan_id' => $karyawan_id,
    ':tahun' => $tahun
]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    // Buat data default jika belum ada
    $total_hak_cuti = 12;
    $cuti_dipergunakan = 0;
    $sisa_cuti = $total_hak_cuti;
    
    $insert = "INSERT INTO hak_cuti (karyawan_id, tahun, total_hak_cuti, cuti_dipergunakan, sisa_cuti) 
               VALUES (:karyawan_id, :tahun, :total_hak_cuti, :cuti_dipergunakan, :sisa_cuti)";
    $stmtInsert = $db->prepare($insert);
    $stmtInsert->execute([
        ':karyawan_id' => $karyawan_id,
        ':tahun' => $tahun,
        ':total_hak_cuti' => $total_hak_cuti,
        ':cuti_dipergunakan' => $cuti_dipergunakan,
        ':sisa_cuti' => $sisa_cuti
    ]);
    
    $data = [
        'karyawan_id' => $karyawan_id,
        'tahun' => $tahun,
        'total_hak_cuti' => $total_hak_cuti,
        'cuti_dipergunakan' => $cuti_dipergunakan,
        'sisa_cuti' => $sisa_cuti
    ];
}

echo json_encode([
    "success" => true,
    "data" => $data
]);
?>