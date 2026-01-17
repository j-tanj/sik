<?php
session_start();
include 'config/database.php';

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$id_user = $_SESSION['user_id'];

// Ambil ID notifikasi dari URL
$id_notifikasi = $_GET['id'] ?? 0;
$link_tujuan = 'index.php'; // Default redirect jika terjadi error

if (!empty($id_notifikasi) && isset($db)) {
    try {
        // Ambil link tujuan SEBELUM ditandai dibaca
        $stmt_link = $db->prepare("SELECT link FROM notifikasi WHERE id = ? AND id_user_tujuan = ?");
        $stmt_link->execute([$id_notifikasi, $id_user]);
        $link = $stmt_link->fetchColumn();
        
        if ($link) {
            $link_tujuan = $link; // Set link tujuan yang benar
        }

        // Tandai sudah dibaca
        // Kita update HANYA jika notifikasi ini milik user yang login
        $stmt_update = $db->prepare(
            "UPDATE notifikasi SET status_baca = 'Dibaca' 
             WHERE id = ? AND id_user_tujuan = ?"
        );
        $stmt_update->execute([$id_notifikasi, $id_user]);
        
    } catch (PDOException $e) {
        error_log("Error saat update notifikasi: " . $e->getMessage());
        // Biarkan redirect ke $link_tujuan (defaultnya index.php)
    }
}

// Redirect ke link asli notifikasi (atau index.php jika gagal)
header('Location: ' . $link_tujuan);
exit;
?>