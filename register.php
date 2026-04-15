<?php
// test_login.php
header('Content-Type: application/json');
include 'koneksi.php';

$response = [
    'status' => 'error',
    'message' => '',
    'data' => null
];

// Test koneksi database
if (!$koneksi) {
    $response['message'] = 'Koneksi database gagal: ' . mysqli_connect_error();
    echo json_encode($response);
    exit;
}

// Test query ke tabel tambahkar
$query = "SELECT COUNT(*) as total FROM tambahkar";
$result = mysqli_query($koneksi, $query);

if (!$result) {
    $response['message'] = 'Query gagal: ' . mysqli_error($koneksi);
    echo json_encode($response);
    exit;
}

$row = mysqli_fetch_assoc($result);
$total_users = $row['total'];

// Ambil sample data
$sample_query = "SELECT id, nama, nip, usertype, jabatan, pos FROM tambahkar LIMIT 3";
$sample_result = mysqli_query($koneksi, $sample_query);
$samples = [];

while ($sample = mysqli_fetch_assoc($sample_result)) {
    $samples[] = $sample;
}

$response['status'] = 'success';
$response['message'] = 'Koneksi database berhasil';
$response['data'] = [
    'total_users' => $total_users,
    'samples' => $samples,
    'table_name' => 'tambahkar',
    'database' => mysqli_get_host_info($koneksi)
];

echo json_encode($response);
mysqli_close($koneksi);
?>