<?php
include "koneksi.php"; // Pastikan koneksi.php menggunakan $pdo

$data = json_decode(file_get_contents("php://input"), true);

$nip = $data['nip'];
$password = $data['password'];

if (!empty($nip) && !empty($password)) {
    try {
        // Ambil data user berdasarkan NIP
        $stmt = $pdo->prepare("SELECT * FROM karyawan WHERE nip = ?");
        $stmt->execute([$nip]);
        $user = $stmt->fetch();

        // Verifikasi apakah user ditemukan dan password cocok
        if ($user && password_verify($password, $user['password'])) {
            // Jangan kirim password kembali ke frontend
            unset($user['password']);
            
            echo json_encode([
                "status" => "success",
                "message" => "Login berhasil!",
                "user" => $user
            ]);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "NIP atau Password salah!"
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
}
?>