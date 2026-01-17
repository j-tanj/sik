<?php
// Endpoint ini hanya merespon dengan JSON
header('Content-Type: application/json');

session_start();
include 'config/database.php';

// Inisialisasi respon
$response = ['success' => false, 'message' => 'Aksi tidak valid.'];

// Pastikan user login dan terverifikasi
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    $response['message'] = 'Anda tidak memiliki hak akses.';
    echo json_encode($response);
    exit;
}

try {
    if (!isset($_POST['id_surat']) || !isset($_POST['tipe_surat'])) {
        throw new Exception('ID surat atau tipe tidak lengkap.');
    }

    $id_surat = $_POST['id_surat'];
    $tipe_surat = $_POST['tipe_surat'];
    $id_surat_masuk = null;
    $id_surat_keluar = null;

    if ($tipe_surat == 'masuk') {
        $id_surat_masuk = $id_surat;
    } else if ($tipe_surat == 'keluar') {
        $id_surat_keluar = $id_surat;
    } else {
        throw new Exception('Tipe surat tidak valid.');
    }

    // Buat token yang aman
    $token = bin2hex(random_bytes(32)); // 64 karakter
    
    // Set tanggal kadaluwarsa 24 jam dari sekarang
    $db->query("SET time_zone = '+07:00'");
    $stmt_exp = $db->query("SELECT NOW() + INTERVAL 24 HOUR");
    $tanggal_kadaluwarsa = $stmt_exp->fetchColumn();
    
    // Simpan ke database
    $stmt_insert = $db->prepare(
        "INSERT INTO shared_links (token, id_surat_masuk, id_surat_keluar, tanggal_kadaluwarsa)
         VALUES (?, ?, ?, ?)"
    );
    $stmt_insert->execute([$token, $id_surat_masuk, $id_surat_keluar, $tanggal_kadaluwarsa]);

    // --- (PERBAIKAN DI SINI) ---
    // Deteksi Base URL secara otomatis, TERMASUK SUB-FOLDER
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    
    // Dapatkan path subdirektori (misal: /sikap atau / jika di root)
    $script_path = dirname($_SERVER['SCRIPT_NAME']);
    
    // Jika path-nya adalah root '/', ubah jadi string kosong agar tidak ada '//'
    if ($script_path == '/') {
        $script_path = '';
    }
    
    // Gabungkan semuanya
    $base_url = $protocol . "://" . $host . $script_path;
    // --- (AKHIR PERBAIKAN) ---

    // Buat link lengkap
    $shareable_link = $base_url . "/lihat_shared.php?token=" . $token;

    $response['success'] = true;
    $response['link'] = $shareable_link;
    $response['message'] = "Link aman ini hanya berlaku selama 24 jam. Salin link di bawah ini.";

} catch (Exception $e) {
    $response['message'] = "Gagal membuat link: " . $e->getMessage();
}

// Kirim respon JSON
echo json_encode($response);
exit;
?>