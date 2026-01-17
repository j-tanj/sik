<?php
$currentPage = 'disposisi';
session_start();

// Check 1: Login & Verifikasi?
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}

include 'config/database.php'; // $db dan fungsi notifikasi sudah ada

// Check 2: Apakah ID Disposisi Tujuan ada di URL?
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['disposisi_error'] = "ID Disposisi tidak valid.";
    header('Location: disposisi.php');
    exit;
}
$id_disposisi_tujuan = $_GET['id'];
$user_unit_kerja_id = $_SESSION['id_unit_kerja'];
$nama_staf_pembaca = $_SESSION['nama_lengkap']; // Nama staf yang sedang login

try {
    // Ambil data disposisi LENGKAP
    $stmt_disp = $db->prepare(
        "SELECT 
            dt.*, 
            d.catatan_disposisi, d.file_lampiran_disposisi, d.id_pengirim, d.id_surat_masuk,
            i.isi_instruksi,
            u_pengirim.nama_lengkap as nama_pengirim,
            sm.nomor_surat, sm.judul_surat, sm.asal_surat, sm.file_surat
         FROM disposisi_tujuan dt
         JOIN disposisi d ON dt.id_disposisi = d.id
         JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
         JOIN users u_pengirim ON d.id_pengirim = u_pengirim.id
         LEFT JOIN instruksi_disposisi i ON d.id_instruksi = i.id
         WHERE dt.id = ? AND dt.id_unit_tujuan = ?
        "
    );
    $stmt_disp->execute([$id_disposisi_tujuan, $user_unit_kerja_id]);
    $disposisi = $stmt_disp->fetch(PDO::FETCH_ASSOC);

    if (!$disposisi) {
        $_SESSION['disposisi_error'] = "Disposisi tidak ditemukan atau bukan untuk unit Anda.";
        header('Location: disposisi.php');
        exit;
    }

    // --- (SESUAI RANCANGAN 5.4) SET OTOMATIS "DI BACA" & PICU NOTIFIKASI ---
    if ($disposisi['status_baca'] == 'Belum Dibaca') {
        // 1. Update status
        $stmt_baca = $db->prepare("UPDATE disposisi_tujuan SET status_baca = 'Dibaca', tanggal_dibaca = NOW() WHERE id = ?");
        $stmt_baca->execute([$id_disposisi_tujuan]);
        
        // 2. Kirim notifikasi ke PENGIRIM
        $id_pengirim = $disposisi['id_pengirim'];
        $judul_surat_safe = htmlspecialchars($disposisi['judul_surat']);
        $pesan_notif = "Disposisi Anda untuk '$judul_surat_safe' telah dibaca oleh $nama_staf_pembaca.";
        $link_notif = "detail_surat_masuk.php?id=" . $disposisi['id_surat_masuk'];
        
        buat_notifikasi($db, $id_pengirim, $pesan_notif, $link_notif);
        
        // 3. Update data $disposisi agar di halaman langsung tampil "Dibaca"
        $disposisi['status_baca'] = 'Dibaca';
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
            <h2>Detail Disposisi: <?php echo htmlspecialchars($disposisi['nomor_surat']); ?></h2>
            <a href="disposisi.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali ke Daftar
            </a>
        </div>
        
        <?php
        if (isset($_SESSION['disposisi_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['disposisi_error']) . '</div>';
            unset($_SESSION['disposisi_error']);
        }
        if (isset($_SESSION['disposisi_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['disposisi_success']) . '</div>';
            unset($_SESSION['disposisi_success']);
        }
        ?>

        <div class="detail-layout">
            
            <div class="detail-data-card">
                <div class="card">
                    <div class="card-header"><h3>Informasi Surat</h3></div>
                    <div class="card-body">
                         <ul class="detail-list">
                            <li><strong>Judul Surat:</strong> <span><?php echo htmlspecialchars($disposisi['judul_surat']); ?></span></li>
                            <li><strong>Nomor Surat:</strong> <span><?php echo htmlspecialchars($disposisi['nomor_surat']); ?></span></li>
                            <li><strong>Asal Surat:</strong> <span><?php echo htmlspecialchars($disposisi['asal_surat']); ?></span></li>
                            <li><strong>File Surat Asli:</strong> 
                                <span>
                                    <a href="uploads/surat_masuk/<?php echo htmlspecialchars($disposisi['file_surat']); ?>" target="_blank" class="btn btn-secondary btn-sm">
                                        <span class="material-icons">visibility</span> Lihat File
                                    </a>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card" style="margin-top: 30px;">
                    <div class="card-header">
                        <h3>Instruksi dari <?php echo htmlspecialchars($disposisi['nama_pengirim']); ?></h3>
                    </div>
                     <div class="card-body">
                         <ul class="detail-list">
                            <li><strong>Instruksi:</strong> 
                                <span style="color: var(--warna-biru); font-weight: 600;">
                                    <?php echo htmlspecialchars($disposisi['isi_instruksi'] ?? 'Tidak ada instruksi cepat'); ?>
                                </span>
                            </li>
                            <li><strong>Catatan:</strong> 
                                <span><?php echo nl2br(htmlspecialchars($disposisi['catatan_disposisi'] ?? 'Tidak ada catatan.')); ?></span>
                            </li>
                            <li><strong>Lampiran Disposisi:</strong> 
                                <span>
                                    <?php if (!empty($disposisi['file_lampiran_disposisi'])): ?>
                                        <a href="uploads/disposisi/<?php echo htmlspecialchars($disposisi['file_lampiran_disposisi']); ?>" target="_blank" class="btn btn-secondary btn-sm">
                                            <span class="material-icons">visibility</span> Lihat Lampiran
                                        </a>
                                    <?php else: ?>
                                        Tidak ada lampiran
                                    <?php endif; ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div> <div class="detail-file-viewer">
                <div class="card">
                    <div class="card-header"><h3>Tindak Lanjut Anda</h3></div>
                    <div class="card-body">
                        <form action="proses_disposisi.php" method="POST">
                            <input type="hidden" name="aksi" value="tindak_lanjut_staf">
                            <input type="hidden" name="id_disposisi_tujuan" value="<?php echo $disposisi['id']; ?>">
                            
                            <ul class="detail-list" style="margin-bottom: 20px;">
                                <li><strong>Status Baca:</strong> 
                                    <span class="status-badge status-verified"><?php echo htmlspecialchars($disposisi['status_baca']); ?></span>
                                </li>
                                 <li><strong>Status Tindak Lanjut:</strong> 
                                    <span class="status-badge <?php echo ($disposisi['status_tindak_lanjut'] == 'Selesai Dikerjakan') ? 'status-verified' : 'status-pending'; ?>">
                                        <?php echo htmlspecialchars($disposisi['status_tindak_lanjut']); ?>
                                    </span>
                                </li>
                            </ul>
                            
                            <?php if ($disposisi['status_tindak_lanjut'] == 'Menunggu'): ?>
                                <div class="form-group">
                                    <label for="catatan_tindak_lanjut">Catatan Tindak Lanjut (Opsional)</label>
                                    <textarea id="catatan_tindak_lanjut" name="catatan_tindak_lanjut" rows="4"></textarea>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" name="selesai_dikerjakan" class="btn btn-primary" onclick="return confirm('Apakah Anda yakin ingin menyelesaikan tugas disposisi ini?');">
                                        <span class="material-icons">check_circle</span>
                                        Tandai Selesai Dikerjakan
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="form-group">
                                    <label>Catatan Tindak Lanjut Anda:</label>
                                    <div class="read-only-box">
                                        <?php echo nl2br(htmlspecialchars($disposisi['catatan_tindak_lanjut'] ?? 'Tidak ada catatan.')); ?>
                                    </div>
                                </div>
                                <p style="text-align: center; font-weight: 500; color: #0F5132;">
                                    Tugas ini telah diselesaikan pada <?php echo date('d M Y H:i', strtotime($disposisi['tanggal_selesai'])); ?>.
                                </p>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div> </div> </main>
</div>
<style>.read-only-box{background-color:#f8f9fa;border:1px solid var(--warna-border);border-radius:4px;padding:12px 15px;min-height:100px;font-size:14px;color:#555;}</style>
<?php include 'layout/footer.php'; ?>