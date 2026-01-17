<?php
session_start();
include 'config/database.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$redirect_page = 'profil.php'; // Halaman redirect

try {
    // --- 1. PROSES UPDATE INFO DASAR ---
    if (isset($_POST['update_info'])) {
        
        $nama_lengkap = $_POST['nama_lengkap'];
        $email = $_POST['email'];
        $no_telp = $_POST['no_telp'];
        
        // Ambil data foto saat ini
        $stmt_current = $db->prepare("SELECT foto_profil FROM users WHERE id = ?");
        $stmt_current->execute([$user_id]);
        $current_foto = $stmt_current->fetchColumn();
        
        $foto_profil_name = $current_foto; // Defaultnya adalah foto lama
        $upload_dir = 'assets/img/profil/';

        // Cek apakah ada file foto baru yang di-upload
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
            $foto_profil_name = $user_id . '_' . time() . '.' . $file_ext;
            $upload_file = $upload_dir . $foto_profil_name;

            $allowed_types = ['jpg', 'jpeg', 'png'];
            if (in_array($file_ext, $allowed_types)) {
                if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_file)) {
                    // Hapus foto lama JIKA bukan 'default.png'
                    if ($current_foto != 'default.png' && !empty($current_foto) && file_exists($upload_dir . $current_foto)) {
                        unlink($upload_dir . $current_foto);
                    }
                } else {
                    throw new Exception("Gagal memindahkan file upload.");
                }
            } else {
                throw new Exception("Hanya format JPG, JPEG, dan PNG yang diizinkan.");
            }
        }

        // Update database
        $stmt_update = $db->prepare(
            "UPDATE users SET nama_lengkap = ?, email = ?, no_telp = ?, foto_profil = ? WHERE id = ?"
        );
        $stmt_update->execute([$nama_lengkap, $email, $no_telp, $foto_profil_name, $user_id]);

        // --- (TAMBAHAN BARU DI SINI) ---
        // Perbarui session agar foto & nama di header berubah
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        $_SESSION['foto_profil'] = $foto_profil_name;
        // --- AKHIR TAMBAHAN ---
        
        $_SESSION['profil_success'] = "Informasi profil berhasil diperbarui.";
    }

    // --- 2. PROSES UPDATE KATA SANDI ---
    if (isset($_POST['update_password'])) {
        
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $konfirmasi_password = $_POST['konfirmasi_password'];

        if ($password_baru !== $konfirmasi_password) {
            throw new Exception("Konfirmasi kata sandi baru tidak cocok.");
        }
        if (empty($password_lama) || empty($password_baru)) {
            throw new Exception("Semua field kata sandi wajib diisi.");
        }

        $stmt_pass = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt_pass->execute([$user_id]);
        $user_hash = $stmt_pass->fetchColumn();

        if (password_verify($password_lama, $user_hash)) {
            $password_hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);
            
            $stmt_update_pass = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt_update_pass->execute([$password_hash_baru, $user_id]);
            
            $_SESSION['profil_success'] = "Kata sandi berhasil diperbarui.";
        } else {
            throw new Exception("Kata sandi saat ini salah.");
        }
    }

} catch (Exception $e) {
    $_SESSION['profil_error'] = $e->getMessage();
}

// Redirect kembali ke halaman profil
header('Location: ' . $redirect_page);
exit;
?>