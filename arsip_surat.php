<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'arsip_surat';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// 2. Muat Database
include 'config/database.php';

// --- LOGIKA TAB ---
$activeTab = $_GET['tab'] ?? 'masuk'; // Default ke tab 'Surat Masuk'

// --- LOGIKA READ (Mengambil Data) ---
$daftar_surat_masuk = [];
$daftar_surat_keluar = [];
$fetch_error = null;

try {
    if ($activeTab == 'masuk') {
        $stmt_masuk = $db->query(
            "SELECT id, nomor_surat, judul_surat, asal_surat, tanggal_diterima, status, file_surat
             FROM surat_masuk
             ORDER BY tanggal_diterima DESC"
        );
        $daftar_surat_masuk = $stmt_masuk->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $activeTab = 'keluar';
        $stmt_keluar = $db->query(
            "SELECT sk.id, sk.nomor_surat, sk.judul_surat, sk.tujuan_surat, sk.tanggal_kirim, sk.file_surat, u.nama_lengkap as nama_pembuat
             FROM surat_keluar sk
             LEFT JOIN users u ON sk.id_pembuat = u.id
             ORDER BY sk.tanggal_kirim DESC"
        );
        $daftar_surat_keluar = $stmt_keluar->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data arsip: " . $e->getMessage();
}

// 5. Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">

    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Arsip Surat</h2>
        </div>

        <?php
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>

        <div class="tab-nav">
            <a href="?tab=masuk" class="tab-link <?php echo ($activeTab == 'masuk') ? 'active' : ''; ?>">
                Arsip Surat Masuk
            </a>
            <a href="?tab=keluar" class="tab-link <?php echo ($activeTab == 'keluar') ? 'active' : ''; ?>">
                Arsip Surat Keluar
            </a>
        </div>

        <div class="tab-content">
            
            <?php if ($activeTab == 'masuk'): ?>
                <div class="card">
                    <div class="card-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nomor Surat</th>
                                    <th>Judul Surat</th>
                                    <th>Asal Surat</th>
                                    <th>Tgl. Diterima</th>
                                    <th>Status</th>
                                    <th style="width: 150px;">Aksi</th> </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftar_surat_masuk)): ?>
                                    <tr><td colspan="6" style="text-align: center;">Arsip surat masuk kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_surat_masuk as $surat): 
                                        $file_path_masuk = 'uploads/surat_masuk/' . htmlspecialchars($surat['file_surat']);
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                            <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                            <td><?php echo htmlspecialchars($surat['asal_surat']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($surat['tanggal_diterima'])); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo ($surat['status'] == 'Diterima') ? 'status-pending' : 'status-verified'; ?>">
                                                    <?php echo htmlspecialchars($surat['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-share" title="Bagikan Link Cepat" 
                                                            data-id-surat="<?php echo $surat['id']; ?>" 
                                                            data-tipe-surat="masuk">
                                                        <span class="material-icons">share</span>
                                                    </button>
                                                    <a href="detail_surat_masuk.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-view" title="Lihat Detail Riwayat">
                                                        <span class="material-icons">visibility</span>
                                                    </a>
                                                    <a href="<?php echo $file_path_masuk; ?>" target="_blank" class="btn-icon btn-preview" title="Preview File">
                                                        <span class="material-icons">find_in_page</span>
                                                    </a>
                                                    <a href="<?php echo $file_path_masuk; ?>" class="btn-icon btn-download" title="Download File" download>
                                                        <span class="material-icons">download</span>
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
            <?php endif; ?>
            
            <?php if ($activeTab == 'keluar'): ?>
                <div class="card">
                    <div class="card-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nomor Surat</th>
                                    <th>Judul Surat</th>
                                    <th>Tujuan</th>
                                    <th>Tgl. Kirim</th>
                                    <th>Pembuat</th>
                                    <th style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftar_surat_keluar)): ?>
                                    <tr><td colspan="6" style="text-align: center;">Arsip surat keluar kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_surat_keluar as $surat): 
                                        $file_path_keluar = 'uploads/surat_keluar/' . htmlspecialchars($surat['file_surat']);
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                            <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                            <td><?php echo htmlspecialchars($surat['tujuan_surat']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($surat['tanggal_kirim'])); ?></td>
                                            <td><?php echo htmlspecialchars($surat['nama_pembuat']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-share" title="Bagikan Link Cepat"
                                                            data-id-surat="<?php echo $surat['id']; ?>" 
                                                            data-tipe-surat="keluar">
                                                        <span class="material-icons">share</span>
                                                    </button>
                                                    <a href="detail_surat_keluar.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-view" title="Lihat Detail">
                                                        <span class="material-icons">visibility</span>
                                                    </a>
                                                    <a href="<?php echo $file_path_keluar; ?>" target="_blank" class="btn-icon btn-preview" title="Preview File">
                                                        <span class="material-icons">find_in_page</span>
                                                    </a>
                                                    <a href="<?php echo $file_path_keluar; ?>" class="btn-icon btn-download" title="Download File" download>
                                                        <span class="material-icons">download</span>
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
            <?php endif; ?>
            
        </div> </main>

</div> <?php
// Muat Footer
include 'layout/footer.php';
?>