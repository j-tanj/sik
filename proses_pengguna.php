<?php
session_start();
include 'config/database.php'; // $db dan fungsi buat_log() sudah tersedia

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    $_SESSION['user_error'] = "Anda tidak memiliki hak akses untuk melakukan tindakan ini.";
    $tab_asal = $_POST['tab_asal'] ?? $_GET['tab_asal'] ?? 'verifikasi';
    header('Location: manajemen_pengguna.php?tab=' . $tab_asal);
    exit;
}

$id_admin = $_SESSION['user_id']; // ID Admin yang melakukan aksi
$tab_redirect = 'semua'; // Default
$redirect_page = 'manajemen_pengguna.php?tab=semua'; // Halaman redirect default

try {
    
    // --- PROSES TAMBAH PENGGUNA ---
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah_pengguna') {
        $redirect_page = 'tambah_pengguna.php'; // Kembali ke form jika error
        
        $nama_lengkap = $_POST['nama_lengkap'];
        $username = $_POST['username'];
        $email = $_POST['email'] ?: null;
        $no_telp = $_POST['no_telp'] ?: null;
        $password = $_POST['password'];
        $id_role = $_POST['id_role'];
        $id_unit_kerja = $_POST['id_unit_kerja'];
        $is_verified = $_POST['is_verified'];

        if (empty($nama_lengkap) || empty($username) || empty($password) || empty($id_role) || empty($id_unit_kerja)) {
            throw new Exception("Field Nama Lengkap, Username, Password, Role, dan Unit Kerja wajib diisi.");
        }
        
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt_check->execute([$username]);
        if ($stmt_check->fetchColumn() > 0) {
            throw new Exception("Username '$username' sudah terpakai.");
        }

        if (!empty($email)) {
            $stmt_check_email = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt_check_email->execute([$email]);
            if ($stmt_check_email->fetchColumn() > 0) {
                throw new Exception("Email '$email' sudah terpakai.");
            }
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt_insert = $db->prepare(
            "INSERT INTO users (nama_lengkap, username, email, no_telp, password_hash, id_role, id_unit_kerja, is_verified) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt_insert->execute([
            $nama_lengkap, $username, $email, $no_telp, $password_hash, $id_role, $id_unit_kerja, $is_verified
        ]);
        
        $new_user_id = $db->lastInsertId();

        // Buat Log
        buat_log($db, $id_admin, 'TAMBAH_PENGGUNA', "Admin menambahkan pengguna baru: $username (ID: $new_user_id)");
        
        $_SESSION['user_success'] = "Pengguna baru berhasil ditambahkan.";
        $redirect_page = 'manajemen_pengguna.php?tab=semua';
    }
    
    // --- (PERBAIKAN) PROSES EDIT PENGGUNA ---
    else if (isset($_POST['aksi']) && $_POST['aksi'] == 'edit_pengguna') {
        $id_user = $_POST['id_user'];
        $redirect_page = 'edit_pengguna.php?id=' . $id_user; // Kembali ke form edit jika error

        // Ambil SEMUA data dari form edit
        $nama_lengkap = $_POST['nama_lengkap'];
        $email = $_POST['email'] ?: null;
        $no_telp = $_POST['no_telp'] ?: null;
        $password_baru = $_POST['password']; // Bisa kosong
        $id_role = $_POST['id_role'];
        $id_unit_kerja = $_POST['id_unit_kerja'];
        $is_verified = $_POST['is_verified'];

        // Validasi dasar
        if (empty($id_user) || empty($nama_lengkap) || empty($id_role) || empty($id_unit_kerja)) {
            throw new Exception("Data tidak lengkap untuk mengedit pengguna.");
        }

        // Cek email duplikat (dari Tahap 12)
        if (!empty($email)) {
            $stmt_check_email = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
            $stmt_check_email->execute([$email, $id_user]);
            if ($stmt_check_email->fetchColumn() > 0) {
                throw new Exception("Email '$email' sudah terpakai oleh pengguna lain.");
            }
        }

        // --- INI LOGIKA UPDATE YANG HILANG (DARI TAHAP 12) ---
        $sql_update = "UPDATE users SET 
                            nama_lengkap = ?, 
                            email = ?, 
                            no_telp = ?, 
                            id_role = ?, 
                            id_unit_kerja = ?, 
                            is_verified = ?";
        $params = [$nama_lengkap, $email, $no_telp, $id_role, $id_unit_kerja, $is_verified];

        // Jika password baru diisi
        if (!empty($password_baru)) {
            $password_hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);
            $sql_update .= ", password_hash = ?";
            $params[] = $password_hash_baru;
        }

        $sql_update .= " WHERE id = ?";
        $params[] = $id_user;

        $stmt_update = $db->prepare($sql_update);
        $stmt_update->execute($params);
        // --- AKHIR LOGIKA UPDATE YANG HILANG ---

        // Ambil username untuk log (dari Tahap 23)
        $stmt_get_user = $db->prepare("SELECT username FROM users WHERE id = ?");
        $stmt_get_user->execute([$id_user]);
        $username_target = $stmt_get_user->fetchColumn();

        buat_log($db, $id_admin, 'EDIT_PENGGUNA', "Admin memperbarui data pengguna: $username_target (ID: $id_user)");
        
        $_SESSION['user_success'] = "Data pengguna berhasil diperbarui.";
        $redirect_page = 'manajemen_pengguna.php?tab=semua';
    }

    // --- PROSES VERIFIKASI PENGGUNA ---
    else if (isset($_GET['verifikasi'])) {
        $tab_redirect = 'verifikasi';
        $redirect_page = 'manajemen_pengguna.php?tab=verifikasi';
        $id_user_verif = $_GET['id_user'];
        
        if (empty($id_user_verif)) { throw new Exception("ID Pengguna tidak ditemukan."); }

        $stmt = $db->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
        $stmt->execute([$id_user_verif]);
            
        // Buat Log
        $stmt_get_user = $db->prepare("SELECT username FROM users WHERE id = ?");
        $stmt_get_user->execute([$id_user_verif]);
        $username_target = $stmt_get_user->fetchColumn();
            
        buat_log($db, $id_admin, 'VERIFIKASI_PENGGUNA', "Admin memverifikasi pengguna: $username_target (ID: $id_user_verif)");
        
        $_SESSION['user_success'] = "Pengguna berhasil diverifikasi.";
    }

    // --- PROSES HAPUS PENGGUNA ---
    else if (isset($_GET['hapus'])) {
        $tab_redirect = $_GET['tab_asal'] ?? 'verifikasi';
        $redirect_page = 'manajemen_pengguna.php?tab=' . $tab_redirect;
        $id_user_hapus = $_GET['id_user'];

        if ($id_user_hapus == $id_admin) { throw new Exception("Anda tidak dapat menghapus akun Anda sendiri."); }
        if (empty($id_user_hapus)) { throw new Exception("ID Pengguna tidak ditemukan."); }

        // Ambil username DULU SEBELUM HAPUS
        $stmt_get_user = $db->prepare("SELECT username FROM users WHERE id = ?");
        $stmt_get_user->execute([$id_user_hapus]);
        $username_target = $stmt_get_user->fetchColumn();

        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id_user_hapus]);
        
        if ($stmt->rowCount() > 0) {
            // Buat Log
            buat_log($db, $id_admin, 'HAPUS_PENGGUNA', "Admin menghapus pengguna: $username_target (ID: $id_user_hapus)");
            $_SESSION['user_success'] = "Pengguna berhasil dihapus.";
        } else {
            throw new Exception("Gagal menghapus pengguna (mungkin tidak ditemukan).");
        }
    }
    
    else {
         throw new Exception("Aksi tidak dikenali.");
    }

} catch (Exception $e) {
    $_SESSION['user_error'] = $e->getMessage();
    
    // Penanganan redirect error
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah_pengguna') {
        $redirect_page = 'tambah_pengguna.php';
    } else if (isset($_POST['aksi']) && $_POST['aksi'] == 'edit_pengguna') {
        $redirect_page = 'edit_pengguna.php?id=' . $_POST['id_user'];
    } else {
        $redirect_page = 'manajemen_pengguna.php?tab=' . $tab_redirect;
    }
}

// Redirect ke halaman yang sesuai
header('Location: ' . $redirect_page);
exit;
?>