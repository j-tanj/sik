<?php
session_start();
// Muat config (termasuk $db dan fungsi buat_notifikasi)
include 'config/database.php'; 

// Pastikan request adalah POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Ambil semua data dari form
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $id_role = $_POST['id_role'];
    $id_unit_kerja = $_POST['id_unit_kerja'];
    
    // (Tambahkan email dan no_telp dari form register)
    $email = $_POST['email'] ?? null;
    $no_telp = $_POST['no_telp'] ?? null;

    // Validasi dasar (pastikan tidak ada yang kosong)
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($id_role) || empty($id_unit_kerja)) {
        $_SESSION['register_error'] = "Semua field wajib diisi.";
        header('Location: register.php');
        exit;
    }

    try {
        // 1. Cek apakah username sudah ada
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt_check->execute([$username]);
        
        if ($stmt_check->fetchColumn() > 0) {
            $_SESSION['register_error'] = "Username '$username' sudah terpakai.";
            header('Location: register.php');
            exit;
        }

        // 2. Buat password hash
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // 3. Masukkan pengguna baru ke database
        $stmt_insert = $db->prepare(
            "INSERT INTO users (nama_lengkap, username, password_hash, id_role, id_unit_kerja, is_verified, email, no_telp) 
             VALUES (?, ?, ?, ?, ?, 0, ?, ?)" // Set is_verified = 0
        );
        
        $stmt_insert->execute([
            $nama_lengkap, $username, $password_hash, $id_role, $id_unit_kerja, $email, $no_telp
        ]);

        // --- (BARU) PICU NOTIFIKASI UNTUK ADMIN ---
        // Sesuai rancangan 5.4: "Khusus Admin, ada pengguna baru mendaftar."
        
        // 4. Siapkan pesan dan link
        $pesan_notif = "Pengguna baru '$username' (Nama: $nama_lengkap) telah mendaftar dan menunggu verifikasi.";
        $link_notif = "manajemen_pengguna.php?tab=verifikasi";
        
        // 5. Ambil semua ID Admin
        $stmt_admin = $db->query("SELECT id FROM users WHERE id_role = 1");
        $admin_ids = $stmt_admin->fetchAll(PDO::FETCH_COLUMN);
        
        // 6. Kirim notifikasi ke setiap Admin
        foreach ($admin_ids as $id_admin) {
            buat_notifikasi($db, $id_admin, $pesan_notif, $link_notif);
        }
        // --- AKHIR BLOK NOTIFIKASI ---

        // Registrasi Berhasil
        $_SESSION['register_success'] = "Registrasi berhasil! Akun Anda sedang menunggu verifikasi oleh Admin.";
        header('Location: login.php');
        exit;

    } catch (PDOException $e) {
        if ($e->getCode() == '23000') { // Error duplikat
             $_SESSION['register_error'] = "Username atau Email mungkin sudah terpakai.";
        } else {
            $_SESSION['register_error'] = "Gagal mendaftar: " . $e->getMessage();
        }
        header('Location: register.php');
        exit;
    }

} else {
    // Jika diakses langsung, tendang ke register
    header('Location: register.php');
    exit;
}
?>