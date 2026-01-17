<?php
$host = 'sikap_db'; // Nama service dari docker-compose.yml
$db_name = 'sikap_db';
$username = 'sikap_user';
$password = 'password123';
$port = '3306'; // Port internal MySQL di Docker

try {
    $db = new PDO(
        "mysql:host=$host;port=$port;dbname=$db_name", 
        $username, 
        $password
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $e) {
    echo "Koneksi gagal: " . $e->getMessage();
}


/* --- FUNGSI GLOBAL LOGGING --- */

/**
 * Mencatat log aktifitas ke database.
 * (Fungsi ini sudah ada)
 */
function buat_log(PDO $db, int $id_user, string $aksi, string $deskripsi): void
{
    try {
        $stmt_log = $db->prepare(
            "INSERT INTO log_aktifitas (id_user, aksi, deskripsi) VALUES (?, ?, ?)"
        );
        $stmt_log->execute([$id_user, $aksi, $deskripsi]);
    } catch (PDOException $e) {
        error_log("Gagal mencatat log: " . $e->getMessage());
    }
}

/* --- (BARU) FUNGSI GLOBAL NOTIFIKASI --- */

/**
 * Membuat notifikasi baru untuk pengguna.
 *
 * @param PDO $db Objek koneksi database PDO.
 * @param int $id_user_tujuan ID pengguna yang akan MENERIMA notifikasi.
 * @param string $pesan Teks notifikasi (misal: "Anda menerima disposisi baru...").
 * @param string $link Halaman tujuan saat notifikasi diklik (misal: "detail_disposisi.php?id=123").
 */
function buat_notifikasi(PDO $db, int $id_user_tujuan, string $pesan, string $link): void
{
    try {
        $stmt_notif = $db->prepare(
            "INSERT INTO notifikasi (id_user_tujuan, pesan, link) VALUES (?, ?, ?)"
        );
        $stmt_notif->execute([$id_user_tujuan, $pesan, $link]);
    } catch (PDOException $e) {
        // Jika notifikasi gagal, jangan hentikan aplikasi
        error_log("Gagal membuat notifikasi: " . $e->getMessage());
    }
}
?>