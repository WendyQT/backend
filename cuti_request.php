<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

include "koneksi.php";
include "config.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode([
        "status" => "error",
        "message" => "JSON tidak diterima"
    ]);
    exit;
}

// ✅ CEK LOGIN
if (!isset($data['id']) || empty($data['id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "User belum login"
    ]);
    exit;
}

$sql = "INSERT INTO cuti (
  id,
  nama, nip, jabatan, unit_kerja, tahun_cuti, lama_cuti,
  tanggal_surat, tanggal_mulai, tanggal_selesai,
  keperluan, alamat, telp,
  pengganti_nama, pengganti_jabatan, pengganti_alamat
) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
  "isssssiissssssss",
  $data['id'],
  $data['nama'],
  $data['nip'],
  $data['jabatan'],
  $data['unitKerja'],
  $data['tahunCuti'],
  $data['lamaCuti'],
  $data['tanggalSurat'],
  $data['tanggalMulai'],
  $data['tanggalSelesai'],
  $data['keperluan'],
  $data['alamat'],
  $data['telp'],
  $data['penggantiNama'],
  $data['penggantiJabatan'],
  $data['penggantiAlamat']
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Data berhasil disimpan"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Execute gagal",
        "mysql" => $stmt->error
    ]);
}
