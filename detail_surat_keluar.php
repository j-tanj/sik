<?php
$currentPage = 'surat_keluar';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Login & Verifikasi?
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}

include 'config/database.php';

// Check 2: ID Surat
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['surat_keluar_error'] = "ID Surat Keluar tidak valid.";
    header('Location: surat_keluar.php');
    exit;
}
$id_surat = $_GET['id'];

// Ambil data surat lengkap
try {
    $stmt_surat = $db->prepare(
        "SELECT 
            sk.*, 
            k.nama_kategori, 
            s.nama_sifat, 
            u.nama_lengkap as nama_pembuat
         FROM surat_keluar sk
         LEFT JOIN kategori_surat k ON sk.id_kategori = k.id
         LEFT JOIN sifat_surat s ON sk.id_sifat = s.id
         LEFT JOIN users u ON sk.id_pembuat = u.id
         WHERE sk.id = ?"
    );
    $stmt_surat->execute([$id_surat]);
    $surat = $stmt_surat->fetch(PDO::FETCH_ASSOC);

    if (!$surat) {
        $_SESSION['surat_keluar_error'] = "Data Surat Keluar tidak ditemukan.";
        header('Location: surat_keluar.php');
        exit;
    }
} catch (PDOException $e) {
    die("Gagal mengambil data: " . $e->getMessage());
}

// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Detail Surat Keluar</h2>
            <a href="surat_keluar.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali ke Daftar
            </a>
        </div>
        
        <div class="detail-layout">
            
            <div class="detail-data-card">
                <div class="card">
                    <div class="card-header">
                        <h3>Informasi Surat</h3>
                    </div>
                    <div class="card-body">
                        <ul class="detail-list">
                            <li><strong>Judul / Perihal:</strong> <span><?php echo htmlspecialchars($surat['judul_surat']); ?></span></li>
                            <li><strong>Nomor Surat:</strong> <span><?php echo htmlspecialchars($surat['nomor_surat']); ?></span></li>
                            <li><strong>Tujuan Surat:</strong> <span><?php echo htmlspecialchars($surat['tujuan_surat']); ?></span></li>
                            <li><strong>Tanggal Kirim:</strong> <span><?php echo date('d M Y', strtotime($surat['tanggal_kirim'])); ?></span></li>
                            <li><strong>Kategori:</strong> <span><?php echo htmlspecialchars($surat['nama_kategori'] ?? 'N/A'); ?></span></li>
                            <li><strong>Sifat:</strong> <span><?php echo htmlspecialchars($surat['nama_sifat'] ?? 'N/A'); ?></span></li>
                            <li><strong>Dibuat oleh:</strong> <span><?php echo htmlspecialchars($surat['nama_pembuat'] ?? 'N/A'); ?></span></li>
                            <li><strong>Catatan:</strong> <span><?php echo nl2br(htmlspecialchars($surat['catatan'] ?? 'Tidak ada catatan.')); ?></span></li>
                        </ul>
                    </div>
                </div>
            </div> <div class="detail-file-viewer">
                <div class="card">
                    <div class="card-header">
                        <h3>File Surat</h3>
                    </div>
                    <div class="card-body file-viewer-body">
                        <?php
                            $file_path = 'uploads/surat_keluar/' . htmlspecialchars($surat['file_surat']);
                            
                            if (file_exists($file_path)) {
                                // Sesuai rancangan, hanya PDF
                                echo '<iframe src="' . $file_path . '" width="100%" height="700px" frameborder="0"></iframe>';
                            } else {
                                echo '<p>File tidak ditemukan.</p>';
                            }
                        ?>
                    </div>
                </div>
            </div> </div> </main>
</div>

<?php include 'layout/footer.php'; ?>