<?php
// File ini (layout/topbar.php) dipanggil SETELAH auth_check.php,
// jadi session dijamin sudah ada.

// Muat koneksi DB dan fungsi notifikasi
include_once 'config/database.php';

// Inisialisasi variabel notifikasi
$unread_count = 0;
$notifikasi_list = [];

// Hanya ambil notifikasi jika pengguna sudah login & $db terkoneksi
if (isset($_SESSION['user_id']) && isset($db)) {
    try {
        $id_user = $_SESSION['user_id'];
        
        // 1. Ambil JUMLAH notifikasi yang belum dibaca
        $stmt_count = $db->prepare("SELECT COUNT(*) FROM notifikasi WHERE id_user_tujuan = ? AND status_baca = 'Belum Dibaca'");
        $stmt_count->execute([$id_user]);
        $unread_count = $stmt_count->fetchColumn();
        
        // 2. Ambil 5 notifikasi terbaru yang belum dibaca
        $stmt_list = $db->prepare(
            "SELECT * FROM notifikasi 
             WHERE id_user_tujuan = ? AND status_baca = 'Belum Dibaca' 
             ORDER BY tanggal_buat DESC 
             LIMIT 5"
        );
        $stmt_list->execute([$id_user]);
        $notifikasi_list = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Gagal mengambil notifikasi di header: " . $e->getMessage());
    }
}
?>

<header class="header">
    
    <button type="button" class="hamburger-btn" id="hamburger-btn">
        <span class="material-icons">menu</span>
    </button>
    
    <div class="header-search-container" id="header-search-container">
        <div class="header-search-bar">
            <form action="pencarian.php" method="GET">
                <button type="button" class="search-close-btn" id="search-close-btn">
                    <span class="material-icons">close</span>
                </button>
                <input type="text" name="q" placeholder="Cari surat..." class="search-input" required>
                <button type="submit" class="search-btn">
                    <span class="material-icons">search</span>
                </button>
            </form>
        </div>
    </div>
    
    <div class="header-user-area" id="header-user-area">
        
        <button type="button" class="mobile-search-btn" id="mobile-search-btn">
            <span class="material-icons">search</span>
        </button>
        
        <div class="notification-wrapper" id="notif-wrapper">
            <button type="button" class="notification-bell" id="notif-bell">
                <span class="material-icons">notifications</span>
                <?php if ($unread_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>
            
            <div class="notification-dropdown" id="notif-dropdown">
                <div class="dropdown-header">Notifikasi (<?php echo $unread_count; ?> baru)</div>
                <div class="dropdown-body">
                    <?php if (empty($notifikasi_list)): ?>
                        <div class="notif-item empty">Tidak ada notifikasi baru.</div>
                    <?php else: ?>
                        <?php foreach ($notifikasi_list as $notif): ?>
                            <a href="proses_notifikasi.php?id=<?php echo $notif['id']; ?>" class="notif-item">
                                <span class="material-icons notif-icon">info</span>
                                <div class="notif-content">
                                    <p><?php echo htmlspecialchars($notif['pesan']); ?></p>
                                    <small><?php echo date('d M Y, H:i', strtotime($notif['tanggal_buat'])); ?></small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="user-profile">
            <a href="profil.php" class="topbar-profile-link" title="Lihat Profil">
                <img src="assets/img/profil/<?php echo htmlspecialchars($_SESSION['foto_profil'] ?? 'default.png'); ?>" 
                     alt="Foto Profil" 
                     class="topbar-profile-pic">
            </a>
            <span><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pengguna'); ?></span>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="logout.php" title="Logout" class="btn-logout">
                    <span class="material-icons">logout</span>
                </a>
            <?php endif; ?>
        </div>
        
    </div>
</header>