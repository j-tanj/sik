<?php
// 1. Set $currentPage
$currentPage = 'disposisi';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// 3. Pengecekan Sesi Login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: profil.php');
    exit;
}

// 4. Muat Database & Header
include 'config/database.php';
include 'layout/header.php';

// 5. Muat Sidebar
include 'layout/sidebar.php';

// --- (PERBAIKAN) LOGIKA PENGAMBILAN DATA BERDASARKAN ROLE ---
$user_role = $_SESSION['id_role'];
// Gunakan isset() untuk keamanan jika session belum ada
$user_unit_kerja_id = $_SESSION['id_unit_kerja'] ?? null; 

$daftar_surat_siap_disposisi = [];
$daftar_disposisi_diterima = [];
$daftar_disposisi_terkirim = [];

try {
    // Tampilan untuk Pimpinan (2) dan Admin (1)
    if ($user_role == 1 || $user_role == 2) {
        // Ambil surat yang SIAP didisposisi (status 'Diterima')
        $stmt_siap = $db->query(
            "SELECT id, nomor_surat, judul_surat, asal_surat, tanggal_diterima
             FROM surat_masuk
             WHERE status = 'Diterima' 
             ORDER BY tanggal_diterima DESC"
        );
        $daftar_surat_siap_disposisi = $stmt_siap->fetchAll(PDO::FETCH_ASSOC);

        // Ambil riwayat disposisi yang TELAH DIKIRIM oleh Pimpinan/Admin
        $stmt_terkirim = $db->prepare(
            "SELECT d.id, sm.id as id_surat_masuk, sm.nomor_surat, sm.judul_surat, d.tanggal_disposisi, GROUP_CONCAT(uk.nama_unit SEPARATOR ', ') as tujuan
             FROM disposisi d
             JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
             JOIN disposisi_tujuan dt ON d.id = dt.id_disposisi
             JOIN unit_kerja uk ON dt.id_unit_tujuan = uk.id
             WHERE d.id_pengirim = ?
             GROUP BY d.id
             ORDER BY d.tanggal_disposisi DESC"
        );
        $stmt_terkirim->execute([$_SESSION['user_id']]);
        $daftar_disposisi_terkirim = $stmt_terkirim->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tampilan untuk Staf Bidang (3)
    // Pastikan $user_unit_kerja_id tidak null sebelum query
    if ($user_role == 3 && $user_unit_kerja_id !== null) {
        // Ambil disposisi yang DITERIMA oleh unit kerja staf ini
        $stmt_diterima = $db->prepare(
            "SELECT 
                dt.id as id_disposisi_tujuan, 
                sm.nomor_surat, 
                sm.judul_surat, 
                u_pengirim.nama_lengkap as nama_pengirim,
                d.tanggal_disposisi,
                dt.status_baca,
                dt.status_tindak_lanjut
             FROM disposisi_tujuan dt
             JOIN disposisi d ON dt.id_disposisi = d.id
             JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
             JOIN users u_pengirim ON d.id_pengirim = u_pengirim.id
             WHERE dt.id_unit_tujuan = ?
             ORDER BY d.tanggal_disposisi DESC"
        );
        $stmt_diterima->execute([$user_unit_kerja_id]);
        $daftar_disposisi_diterima = $stmt_diterima->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data: " . $e->getMessage();
}
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <div class="content-header">
            <h2>Manajemen Disposisi</h2>
        </div>

        <?php
        if (isset($_SESSION['disposisi_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['disposisi_success']) . '</div>';
            unset($_SESSION['disposisi_success']);
        }
        if (isset($_SESSION['disposisi_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['disposisi_error']) . '</div>';
            unset($_SESSION['disposisi_error']);
        }
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>

        <?php if ($user_role == 1 || $user_role == 2): ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>Surat Masuk Siap Disposisi</h3>
                </div>
                <div class="card-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Judul Surat</th>
                                <th>Asal Surat</th>
                                <th>Tanggal Diterima</th>
                                <th style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_surat_siap_disposisi)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Tidak ada surat baru yang menunggu disposisi.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_surat_siap_disposisi as $surat): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                        <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                        <td><?php echo htmlspecialchars($surat['asal_surat']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($surat['tanggal_diterima'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="buat_disposisi.php?id=<?php echo $surat['id']; ?>" class="btn btn-primary btn-sm">
                                                    <span class="material-icons">assignment</span>
                                                    Disposisi
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>Riwayat Disposisi Terkirim</h3>
                </div>
                <div class="card-body">
                    <table class="data-table">
                         <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Judul Surat</th>
                                <th>Tanggal Kirim</th>
                                <th>Tujuan Disposisi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                         <tbody>
                            <?php if (empty($daftar_disposisi_terkirim)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Anda belum mengirim disposisi apapun.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_disposisi_terkirim as $disposisi): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($disposisi['nomor_surat']); ?></td>
                                        <td><?php echo htmlspecialchars($disposisi['judul_surat']); ?></td>
                                        <td><?php echo date('d M Y H:i', strtotime($disposisi['tanggal_disposisi'])); ?></td>
                                        <td><?php echo htmlspecialchars($disposisi['tujuan']); ?></td>
                                        <td>
                                            <a href="detail_surat_masuk.php?id=<?php echo $disposisi['id_surat_masuk']; ?>" class="btn-icon btn-view" title="Lihat Riwayat Lengkap">
                                                <span class="material-icons">visibility</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
        <?php if ($user_role == 3): ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>Disposisi Diterima (Untuk Unit Anda)</h3>
                </div>
                <div class="card-body">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nomor Surat</th>
                                <th>Judul Surat</th>
                                <th>Pengirim Disposisi</th>
                                <th>Tanggal Diterima</th>
                                <th>Status Baca</th>
                                <th>Status Tindak Lanjut</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($user_unit_kerja_id === null): ?>
                                <tr><td colspan="7" style="text-align: center; color: red;">Error: Akun Anda belum terasosiasi dengan Unit Kerja.</td></tr>
                            <?php elseif (empty($daftar_disposisi_diterima)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">Tidak ada disposisi untuk unit kerja Anda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_disposisi_diterima as $disposisi): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($disposisi['nomor_surat']); ?></td>
                                        <td><?php echo htmlspecialchars($disposisi['judul_surat']); ?></td>
                                        <td><?php echo htmlspecialchars($disposisi['nama_pengirim']); ?></td>
                                        <td><?php echo date('d M Y H:i', strtotime($disposisi['tanggal_disposisi'])); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo ($disposisi['status_baca'] == 'Dibaca') ? 'status-verified' : 'status-pending'; ?>">
                                                <?php echo htmlspecialchars($disposisi['status_baca']); ?>
                                            </span>
                                        </td>
                                        <td>
                                             <span class="status-badge <?php echo ($disposisi['status_tindak_lanjut'] == 'Selesai Dikerjakan') ? 'status-verified' : 'status-pending'; ?>">
                                                <?php echo htmlspecialchars($disposisi['status_tindak_lanjut']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="detail_disposisi.php?id=<?php echo $disposisi['id_disposisi_tujuan']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <span class="material-icons">open_in_new</span>
                                                Lihat
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
        </main>
</div>
<?php
// Muat Footer
include 'layout/footer.php';
?>