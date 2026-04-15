<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

include 'koneksi.php'; // Adjust this to your database connection file

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (isset($data['id'])) {
        $id = mysqli_real_escape_string($koneksi, $data['id']);
        
        // Optional: Check if the leave request is already approved or rejected
        $checkQuery = "SELECT status FROM cuti WHERE id = '$id'";
        $checkResult = mysqli_query($koneksi, $checkQuery);
        
        if ($checkResult && mysqli_num_rows($checkResult) > 0) {
            $row = mysqli_fetch_assoc($checkResult);
            $status = $row['status'];
            
            // Only allow deletion of approved or rejected requests
            if ($status == 'disetujui' || $status == 'ditolak') {
                $query = "DELETE FROM cuti WHERE id = '$id'";
                
                if (mysqli_query($koneksi, $query)) {
                    $response['success'] = true;
                    $response['message'] = 'Data cuti berhasil dihapus';
                } else {
                    $response['message'] = 'Gagal menghapus data: ' . mysqli_error($koneksi);
                }
            } else {
                $response['message'] = 'Hanya data cuti yang sudah disetujui atau ditolak yang dapat dihapus';
            }
        } else {
            $response['message'] = 'Data cuti tidak ditemukan';
        }
    } else {
        $response['message'] = 'ID tidak ditemukan';
    }
} else {
    $response['message'] = 'Method tidak diizinkan';
}

echo json_encode($response);
?>