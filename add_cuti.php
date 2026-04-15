<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'sendik');

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $conn->connect_error]);
    exit();
}

date_default_timezone_set('Asia/Jakarta');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit();
}

// Mulai transaction
$conn->begin_transaction();

try {
    // INSERT KE TABEL CUTI
    $sql_cuti = "INSERT INTO cuti (
        nama, 
        nip, 
        jabatan, 
        unit_kerja, 
        periode_tahun, 
        jumlah_hari,
        tanggal_mulai, 
        tanggal_selesai, 
        keperluan, 
        alamat, 
        no_telp,
        status, 
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt_cuti = $conn->prepare($sql_cuti);
    
    // PERBAIKAN: gunakan 'hak_cuti_diminta'
    $jumlah_hari = intval($input['hak_cuti_diminta'] ?? 0);
    
    $stmt_cuti->bind_param(
        "ssssiisssssss",
        $input['nama'],
        $input['nip'],
        $input['jabatan'],
        $input['unit_kerja'],
        $input['periode_tahun'],
        $jumlah_hari,
        $input['tanggal_mulai'],
        $input['tanggal_selesai'],
        $input['keperluan'],
        $input['alamat'],
        $input['no_telp'],
        $input['status'],
        $input['created_at']
    );
    
    if (!$stmt_cuti->execute()) {
        throw new Exception("Gagal menyimpan data cuti: " . $stmt_cuti->error);
    }
    
    $cuti_id = $conn->insert_id;
    
    // PERBAIKAN: Update tabel karyawan dengan nama kolom yang benar
    $hak_cuti_diminta = intval($input['hak_cuti_diminta'] ?? 0);
    
    // Cek apakah karyawan dengan NIP ini ada
    $check_karyawan = "SELECT id, hak_cuti, cuti_dipergunakan, sisa_cuti FROM karyawan WHERE nip = ?";
    $stmt_check = $conn->prepare($check_karyawan);
    $stmt_check->bind_param("s", $input['nip']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($row_karyawan = $result_check->fetch_assoc()) {
        // Update karyawan yang sudah ada
        $new_dipergunakan = $row_karyawan['cuti_dipergunakan'] + $hak_cuti_diminta;
        $new_sisa = $row_karyawan['hak_cuti'] - $new_dipergunakan;
        
        $update_karyawan = "UPDATE karyawan 
                           SET cuti_dipergunakan = ?,
                               cuti_diminta = ?,
                               sisa_cuti = ?
                           WHERE nip = ?";
        $stmt_update = $conn->prepare($update_karyawan);
        $stmt_update->bind_param("iiis", $new_dipergunakan, $hak_cuti_diminta, $new_sisa, $input['nip']);
        $stmt_update->execute();
        
        $sisa_cuti = $new_sisa;
    } else {
        // Karyawan belum ada di tabel karyawan, buat baru
        $hak_cuti = 12;
        $cuti_dipergunakan = $hak_cuti_diminta;
        $sisa_cuti = $hak_cuti - $cuti_dipergunakan;
        
        // PERBAIKAN: Sesuaikan jumlah parameter dengan struktur tabel
        $insert_karyawan = "INSERT INTO karyawan (nama, nip, jabatan, pos, hak_cuti, cuti_dipergunakan, cuti_diminta, sisa_cuti) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($insert_karyawan);
        $stmt_insert->bind_param(
            "ssssiiii",
            $input['nama'],
            $input['nip'],
            $input['jabatan'],
            $input['unit_kerja'], // ini untuk kolom 'pos'
            $hak_cuti,
            $cuti_dipergunakan,
            $cuti_diminta,
            $sisa_cuti
        );
        $stmt_insert->execute();
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Permohonan cuti berhasil dikirim',
        'cuti_id' => $cuti_id,
        'sisa_cuti' => $sisa_cuti ?? 0
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>