<?php
session_start();
include 'config/database.php';

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    $_SESSION['role_error'] = "Anda tidak memiliki hak akses untuk tindakan ini.";
    header('Location: role_management.php');
    exit;
}

try {
    if (isset($_POST['simpan_hak_akses'])) {
        $id_role = $_POST['id_role'];
        $menu_akses = $_POST['menu_akses'] ?? []; // Ambil array menu yang dicentang

        if (empty($id_role)) {
            throw new Exception("Role ID tidak valid.");
        }
        
        // Role Admin (ID 1) tidak boleh diubah
        if ($id_role == 1) {
            throw new Exception("Hak akses Admin tidak dapat diubah.");
        }

        // --- Simpan ke Database (Transaksi) ---
        $db->beginTransaction();

        // 1. Hapus semua hak akses lama untuk role ini
        $stmt_delete = $db->prepare("DELETE FROM role_menu_akses WHERE id_role = ?");
        $stmt_delete->execute([$id_role]);
        
        // 2. Masukkan hak akses baru yang dicentang
        $stmt_insert = $db->prepare("INSERT INTO role_menu_akses (id_role, menu_key) VALUES (?, ?)");
        
        // Tambahkan 'profil' secara paksa, karena wajib ada
        if (!in_array('profil', $menu_akses)) {
            $menu_akses[] = 'profil';
        }
        
        foreach ($menu_akses as $menu_key) {
            $stmt_insert->execute([$id_role, $menu_key]);
        }

        // 3. Commit
        $db->commit();
        
        $_SESSION['role_success'] = "Hak akses berhasil diperbarui.";
        
    } else {
        throw new Exception("Aksi tidak valid.");
    }

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $_SESSION['role_error'] = $e->getMessage();
}

// Redirect kembali ke halaman pengaturan dengan role_id yang sama
header('Location: role_management.php?role_id=' . $id_role);
exit;
?>