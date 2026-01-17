<?php
$currentPage = 'surat_masuk'; // Tetap highlight menu Surat Masuk
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Login & Verifikasi?
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}

include 'config/database.php';

// Check 2: Apakah ID surat ada di URL?
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['surat_error'] = "ID Surat Masuk tidak valid.";
    header('Location: surat_masuk.php');
    exit;
}
$id_surat = $_GET['id'];
$riwayat_disposisi = []; // Inisialisasi array riwayat

// Ambil data surat yang akan ditampilkan
try {
    // Query 1: Ambil data surat
    $stmt_surat = $db->prepare(
        "SELECT 
            sm.*, 
            k.nama_kategori, 
            s.nama_sifat, 
            u.nama_lengkap as nama_penerima
         FROM surat_masuk sm
         LEFT JOIN kategori_surat k ON sm.id_kategori = k.id
         LEFT JOIN sifat_surat s ON sm.id_sifat = s.id
         LEFT JOIN users u ON sm.id_penerima = u.id
         WHERE sm.id = ?"
    );
    $stmt_surat->execute([$id_surat]);
    $surat = $stmt_surat->fetch(PDO::FETCH_ASSOC);

    if (!$surat) {
        $_SESSION['surat_error'] = "Data Surat Masuk tidak ditemukan.";
        header('Location: surat_masuk.php');
        exit;
    }
    
    // --- (BARU) Query 2: Ambil Riwayat Disposisi ---
    // Query ini akan mengambil semua disposisi untuk surat ini
    // dan semua tujuannya, diurutkan
    $stmt_riwayat = $db->prepare(
        "SELECT 
            d.id as id_disposisi,
            d.catatan_disposisi,
            d.file_lampiran_disposisi,
            d.tanggal_disposisi,
            u_pengirim.nama_lengkap as nama_pengirim,
            i.isi_instruksi,
            dt.id as id_disposisi_tujuan,
            dt.status_baca,
            dt.tanggal_dibaca,
            dt.status_tindak_lanjut,
            dt.tanggal_selesai,
            dt.catatan_tindak_lanjut,
            uk_tujuan.nama_unit as nama_unit_tujuan
         FROM disposisi d
         JOIN users u_pengirim ON d.id_pengirim = u_pengirim.id
         JOIN disposisi_tujuan dt ON d.id = dt.id_disposisi
         JOIN unit_kerja uk_tujuan ON dt.id_unit_tujuan = uk_tujuan.id
         LEFT JOIN instruksi_disposisi i ON d.id_instruksi = i.id
         WHERE d.id_surat_masuk = ?
         ORDER BY d.tanggal_disposisi ASC, dt.id ASC"
    );
    $stmt_riwayat->execute([$id_surat]);
    
    // Kelompokkan data berdasarkan id_disposisi (untuk format tree-view)
    $riwayat_disposisi_raw = $stmt_riwayat->fetchAll(PDO::FETCH_ASSOC);
    $riwayat_disposisi = [];
    foreach ($riwayat_disposisi_raw as $item) {
        $id_disposisi = $item['id_disposisi'];
        if (!isset($riwayat_disposisi[$id_disposisi])) {
            // Ini adalah data "induk" disposisi
            $riwayat_disposisi[$id_disposisi] = [
                'nama_pengirim' => $item['nama_pengirim'],
                'tanggal_disposisi' => $item['tanggal_disposisi'],
                'catatan_disposisi' => $item['catatan_disposisi'],
                'isi_instruksi' => $item['isi_instruksi'],
                'file_lampiran_disposisi' => $item['file_lampiran_disposisi'],
                'tujuan' => [] // Siapkan array untuk "anak"
            ];
        }
        // Tambahkan data "anak" (tujuan)
        $riwayat_disposisi[$id_disposisi]['tujuan'][] = $item;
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
            <h2>Detail Surat Masuk</h2>
            <a href="surat_masuk.php" class="btn btn-secondary">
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
                            <li><strong>Asal Surat:</strong> <span><?php echo htmlspecialchars($surat['asal_surat']); ?></span></li>
                            <li><strong>Tanggal Surat:</strong> <span><?php echo date('d M Y', strtotime($surat['tanggal_surat'])); ?></span></li>
                            <li><strong>Tanggal Diterima:</strong> <span><?php echo date('d M Y', strtotime($surat['tanggal_diterima'])); ?></span></li>
                            <li><strong>Kategori:</strong> <span><?php echo htmlspecialchars($surat['nama_kategori'] ?? 'N/A'); ?></span></li>
                            <li><strong>Sifat:</strong> <span><?php echo htmlspecialchars($surat['nama_sifat'] ?? 'N/A'); ?></span></li>
                            <li><strong>Status Saat Ini:</strong> <span class="status-badge status-pending"><?php echo htmlspecialchars($surat['status']); ?></span></li>
                            <li><strong>Diterima oleh:</strong> <span><?php echo htmlspecialchars($surat['nama_penerima'] ?? 'N/A'); ?></span></li>
                        </ul>
                    </div>
                </div>

                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h3>Riwayat Disposisi</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($riwayat_disposisi)): ?>
                            <p style="text-align: center; color: #777;">Belum ada riwayat disposisi untuk surat ini.</p>
                        <?php else: ?>
                            <div class="disposisi-history">
                                <?php foreach ($riwayat_disposisi as $id => $disposisi_induk): ?>
                                    <div class="history-item">
                                        <div class="history-header">
                                            <span class="history-actor"><?php echo htmlspecialchars($disposisi_induk['nama_pengirim']); ?></span>
                                            <span class="history-date"><?php echo date('d M Y H:i', strtotime($disposisi_induk['tanggal_disposisi'])); ?></span>
                                        </div>
                                        <div class="history-body">
                                            <p><strong>Instruksi:</strong> <?php echo htmlspecialchars($disposisi_induk['isi_instruksi'] ?? '-'); ?></p>
                                            <p><strong>Catatan:</strong> <?php echo nl2br(htmlspecialchars($disposisi_induk['catatan_disposisi'] ?? '-')); ?></p>
                                            <?php if ($disposisi_induk['file_lampiran_disposisi']): ?>
                                                <p><strong>Lampiran Disposisi:</strong> 
                                                    <a href="uploads/disposisi/<?php echo htmlspecialchars($disposisi_induk['file_lampiran_disposisi']); ?>" target="_blank" class="btn-link">
                                                        Lihat Lampiran
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="history-tujuan-list">
                                                <strong>Diteruskan ke:</strong>
                                                <?php foreach ($disposisi_induk['tujuan'] as $tujuan): ?>
                                                    <div class="tujuan-item">
                                                        <div class="tujuan-header">
                                                            <span class_name="tujuan-unit"><?php echo htmlspecialchars($tujuan['nama_unit_tujuan']); ?></span>
                                                        </div>
                                                        <div class="tujuan-status">
                                                            <span class="status-badge <?php echo ($tujuan['status_baca'] == 'Dibaca') ? 'status-verified' : 'status-pending'; ?>">
                                                                <?php echo htmlspecialchars($tujuan['status_baca']); ?>
                                                            </span>
                                                            <span class="status-badge <?php echo ($tujuan['status_tindak_lanjut'] == 'Selesai Dikerjakan') ? 'status-verified' : 'status-pending'; ?>">
                                                                <?php echo htmlspecialchars($tujuan['status_tindak_lanjut']); ?>
                                                            </span>
                                                        </div>
                                                        <?php if ($tujuan['status_tindak_lanjut'] == 'Selesai Dikerjakan'): ?>
                                                            <div class="tujuan-catatan">
                                                                <strong>Catatan Staf:</strong> <?php echo nl2br(htmlspecialchars($tujuan['catatan_tindak_lanjut'] ?? 'Tidak ada catatan.')); ?>
                                                                <small>(Selesai: <?php echo date('d M Y H:i', strtotime($tujuan['tanggal_selesai'])); ?>)</small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div> <div class="detail-file-viewer">
                <div class="card">
                    <div class="card-header">
                        <h3>File Surat Asli</h3>
                    </div>
                    <div class="card-body file-viewer-body">
                        <?php
                            $file_path = 'uploads/surat_masuk/' . htmlspecialchars($surat['file_surat']);
                            $file_ext = pathinfo($file_path, PATHINFO_EXTENSION);
                            
                            if (file_exists($file_path)) {
                                if (in_array($file_ext, ['pdf'])) {
                                    echo '<iframe src="' . $file_path . '" width="100%" height="700px" frameborder="0"></iframe>';
                                } else if (in_array($file_ext, ['doc', 'docx'])) {
                                    echo '<div class="file-download-box">';
                                    echo '<span class="material-icons">description</span>';
                                    echo '<p>File DOC/DOCX tidak dapat ditampilkan langsung.</p>';
                                    echo '<a href="' . $file_path . '" class="btn btn-primary" download>
                                            <span class="material-icons">download</span>
                                            Download File
                                          </a>';
                                    echo '</div>';
                                } else {
                                    echo '<p>Format file tidak didukung untuk preview.</p>';
                                }
                            } else {
                                echo '<p>File tidak ditemukan.</p>';
                            }
                        ?>
                    </div>
                </div>
            </div> </div> </main>
</div>

<?php include 'layout/footer.php'; ?>