<?php
// File: utils/auth_check.php

/**
 * Penjaga keamanan global.
 * Memeriksa apakah pengguna sudah login, terverifikasi, dan
 * memiliki hak akses ke menu yang diminta.
 *
 * @param string $menu_key Kunci menu yang ingin diakses (misal: 'surat_masuk').
 */
function check_menu_access(string $menu_key): void
{
    // 1. Mulai session jika belum dimulai
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 2. Cek apakah sudah login?
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    // --- (PERBAIKAN LOGIKA) ---

    // 3. Cek Status Verifikasi
    $is_verified = $_SESSION['is_verified'] ?? 0;

    if ($is_verified == 0) {
        // Jika PENGGUNA BELUM TERVERIFIKASI
        
        if ($menu_key == 'profil') {
            // 3a. Dia mencoba mengakses 'profil.php'. Ini SATU-SATUNYA yang diizinkan.
            return; // Biarkan lewat
        } else {
            // 3b. Dia mencoba mengakses halaman LAIN (index.php, dll).
            // Paksa dia kembali ke 'profil.php'.
            header('Location: profil.php');
            exit;
        }
    }

    // 4. Cek Hak Akses Menu (HANYA JIKA SUDAH TERVERIFIKASI)
    $menu_akses = $_SESSION['menu_akses'] ?? [];
    
    // Pengecualian: 'profil' selalu diizinkan untuk pengguna terverifikasi
    if ($menu_key == 'profil') {
        return; // Biarkan lewat
    }

    if (!in_array($menu_key, $menu_akses)) {
        // Jika terverifikasi, TAPI tidak punya hak akses ke menu ini
        $_SESSION['page_error'] = "Anda tidak memiliki hak akses untuk membuka halaman '$menu_key'.";
        
        // Mencegah loop jika Pimpinan tidak punya akses ke dashboard
        if ($menu_key == 'dashboard') {
            // Biarkan saja di halaman dashboard, tapi akan ada pesan error
            return; 
        } else {
            header('Location: index.php'); // Arahkan ke dashboard
            exit;
        }
    }
    
    // Jika lolos semua pengecekan (login, verifikasi, dan hak akses)
    return;
}
?>