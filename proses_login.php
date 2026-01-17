<?php
// Selalu mulai session
session_start();

// Muat koneksi database
include 'config/database.php';

// Pastikan request adalah POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = "Username dan Password tidak boleh kosong.";
        header('Location: login.php');
        exit;
    }

    try {
        // 1. Cari pengguna
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Periksa apakah pengguna ditemukan DAN password-nya cocok
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // 3. Ambil hak akses menu
            $stmt_akses = $db->prepare("SELECT menu_key FROM role_menu_akses WHERE id_role = ?");
            $stmt_akses->execute([$user['id_role']]);
            $menu_akses_raw = $stmt_akses->fetchAll(PDO::FETCH_COLUMN);
            
            // 4. Simpan semua data ke Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['id_role'] = $user['id_role'];
            $_SESSION['is_verified'] = $user['is_verified'];
            $_SESSION['id_unit_kerja'] = $user['id_unit_kerja'];
            $_SESSION['menu_akses'] = $menu_akses_raw;
            

            // Simpan foto profil ke session
            $_SESSION['foto_profil'] = $user['foto_profil'];
            // --- AKHIR TAMBAHAN ---
            
            unset($_SESSION['login_error']);

            // 5. Arahkan berdasarkan status verifikasi
            if ($user['is_verified'] == 1) {
                header('Location: index.php');
            } else {
                header('Location: profil.php');
            }
            exit;

        } else {
            // Pengguna tidak ditemukan atau password salah
            $_SESSION['login_error'] = "Username atau Password salah.";
            header('Location: login.php');
            exit;
        }

    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Terjadi masalah koneksi: " . $e->getMessage();
        header('Location: login.php');
        exit;
    }

} else {
    header('Location: login.php');
    exit;
}
?>