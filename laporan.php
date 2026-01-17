<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'laporan';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// 2. Muat Database
include 'config/database.php';

// --- LOGIKA FILTER DAN PENGAMBILAN DATA ---

// Set tanggal default
$tanggal_mulai_default = date('Y-m-d', strtotime('-30 days'));
$tanggal_selesai_default = date('Y-m-d');
$tanggal_mulai = $_GET['tgl_mulai'] ?? $tanggal_mulai_default;
$tanggal_selesai = $_GET['tgl_selesai'] ?? $tanggal_selesai_default;

// Inisialisasi data laporan
$rekap_surat_masuk = 0;
$rekap_surat_keluar = 0;
$rekap_disposisi_selesai = 0;
$rekap_disposisi_menunggu = 0;
$hasil_gabungan = []; // (BARU) Untuk tabel
$fetch_error = null;

try {
    // --- (REVISI) Kueri 4 Kartu Rekap (Sekarang konsisten dengan filter surat) ---
    
    // 1. Hitung total Surat Masuk
    $stmt_sm = $db->prepare("SELECT COUNT(*) FROM surat_masuk WHERE tanggal_diterima BETWEEN ? AND ?");
    $stmt_sm->execute([$tanggal_mulai, $tanggal_selesai]);
    $rekap_surat_masuk = $stmt_sm->fetchColumn();

    // 2. Hitung total Surat Keluar
    $stmt_sk = $db->prepare("SELECT COUNT(*) FROM surat_keluar WHERE tanggal_kirim BETWEEN ? AND ?");
    $stmt_sk->execute([$tanggal_mulai, $tanggal_selesai]);
    $rekap_surat_keluar = $stmt_sk->fetchColumn();
    
    // 3. Hitung disposisi Selesai (berdasarkan TANGGAL SURAT MASUK)
    $stmt_disp_selesai = $db->prepare(
        "SELECT COUNT(dt.id) FROM disposisi_tujuan dt
         JOIN disposisi d ON dt.id_disposisi = d.id
         JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
         WHERE dt.status_tindak_lanjut = 'Selesai Dikerjakan' AND sm.tanggal_diterima BETWEEN ? AND ?"
    );
    $stmt_disp_selesai->execute([$tanggal_mulai, $tanggal_selesai]);
    $rekap_disposisi_selesai = $stmt_disp_selesai->fetchColumn();
    
    // 4. Hitung disposisi Menunggu (berdasarkan TANGGAL SURAT MASUK)
    $stmt_disp_menunggu = $db->prepare(
        "SELECT COUNT(dt.id) FROM disposisi_tujuan dt
         JOIN disposisi d ON dt.id_disposisi = d.id
         JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
         WHERE dt.status_tindak_lanjut = 'Menunggu' AND sm.tanggal_diterima BETWEEN ? AND ?"
    );
    $stmt_disp_menunggu->execute([$tanggal_mulai, $tanggal_selesai]);
    $rekap_disposisi_menunggu = $stmt_disp_menunggu->fetchColumn();

    // --- (BARU) Kueri 5: Tabel Gabungan (Surat Masuk + Surat Keluar) ---
    $sql_masuk = "(
        SELECT 
            sm.id, sm.judul_surat, sm.nomor_surat, sm.asal_surat AS pihak_terkait, 
            sm.tanggal_diterima AS tanggal_relevan, 
            'Masuk' AS tipe_surat,
            sm.status AS status_surat,
            COUNT(dt.id) AS total_disposisi,
            SUM(CASE WHEN dt.status_tindak_lanjut = 'Selesai Dikerjakan' THEN 1 ELSE 0 END) AS total_selesai
        FROM surat_masuk sm
        LEFT JOIN disposisi d ON sm.id = d.id_surat_masuk
        LEFT JOIN disposisi_tujuan dt ON d.id = dt.id_disposisi
        WHERE sm.tanggal_diterima BETWEEN :tgl_mulai AND :tgl_selesai
        GROUP BY sm.id
    )";
    
    $sql_keluar = "(
        SELECT 
            sk.id, sk.judul_surat, sk.nomor_surat, sk.tujuan_surat AS pihak_terkait, 
            sk.tanggal_kirim AS tanggal_relevan, 
            'Keluar' AS tipe_surat,
            'N/A' AS status_surat, -- Placeholder
            NULL AS total_disposisi, -- Placeholder
            NULL AS total_selesai -- Placeholder
        FROM surat_keluar sk
        WHERE sk.tanggal_kirim BETWEEN :tgl_mulai AND :tgl_selesai
    )";

    // Gabungkan kueri
    $sql_union = $sql_masuk . " UNION ALL " . $sql_keluar . " ORDER BY tanggal_relevan DESC";
    
    $stmt_union = $db->prepare($sql_union);
    $stmt_union->execute(['tgl_mulai' => $tanggal_mulai, 'tgl_selesai' => $tanggal_selesai]);
    $hasil_gabungan = $stmt_union->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data laporan: " . $e->getMessage();
}

// 5. Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Laporan Rekapitulasi</h2>
        </div>

        <?php
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>

        <div class="card">
            <div class="card-body">
                <form action="laporan.php" method="GET" class="form-filter-inline">
                    <div class="form-group">
                        <label for="tgl_mulai">Dari Tanggal</label>
                        <input type="date" id="tgl_mulai" name="tgl_mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="tgl_selesai">Sampai Tanggal</label>
                        <input type="date" id="tgl_selesai" name="tgl_selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <span class="material-icons">filter_alt</span>
                        Filter
                    </button>
                    <a href="export_pdf.php?tgl_mulai=<?php echo $tanggal_mulai; ?>&tgl_selesai=<?php echo $tanggal_selesai; ?>" 
                       class="btn btn-secondary" target="_blank" id="btnExportPDF">
                        <span class="material-icons">picture_as_pdf</span>
                        Export to PDF
                    </a>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h3>Rekap Laporan (<?php echo date('d M Y', strtotime($tanggal_mulai)); ?> - <?php echo date('d M Y', strtotime($tanggal_selesai)); ?>)</h3>
            </div>
            <div class="card-body">
                <div class="rekap-grid">
                    <div class="rekap-item">
                        <span class="rekap-value"><?php echo $rekap_surat_masuk; ?></span>
                        <span class="rekap-label">Total Surat Masuk</span>
                        <span class="material-icons rekap-icon" style="color: #1E4F7F;">mail</span>
                    </div>
                     <div class="rekap-item">
                        <span class="rekap-value"><?php echo $rekap_surat_keluar; ?></span>
                        <span class="rekap-label">Total Surat Keluar</span>
                        <span class="material-icons rekap-icon" style="color: #1976D2;">send</span>
                    </div>
                     <div class="rekap-item">
                        <span class="rekap-value"><?php echo $rekap_disposisi_selesai; ?></span>
                        <span class="rekap-label">Disposisi Selesai</span>
                        <span class="material-icons rekap-icon" style="color: #0F5132;">check_circle</span>
                    </div>
                     <div class="rekap-item">
                        <span class="rekap-value"><?php echo $rekap_disposisi_menunggu; ?></span>
                        <span class="rekap-label">Disposisi Menunggu</span>
                        <span class="material-icons rekap-icon" style="color: #FF6F00;">pending</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 30px;">
            <div class="card-header">
                <h3>Data Surat Gabungan</h3>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tipe</th>
                            <th>Nomor Surat</th>
                            <th>Judul Surat</th>
                            <th>Pihak Terkait</th>
                            <th>Tanggal</th>
                            <th>Status Disposisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hasil_gabungan)): ?>
                            <tr><td colspan="6" style="text-align: center;">Tidak ada data surat pada rentang tanggal ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($hasil_gabungan as $surat): ?>
                                <tr>
                                    <td>
                                        <span class="status-badge <?php echo ($surat['tipe_surat'] == 'Masuk') ? 'status-log' : 'status-verified'; ?>">
                                            <?php echo htmlspecialchars($surat['tipe_surat']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['pihak_terkait']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($surat['tanggal_relevan'])); ?></td>
                                    <td>
                                        <?php
                                        // Logika Status Disposisi
                                        if ($surat['tipe_surat'] == 'Keluar') {
                                            // --- PERBAIKAN DI SINI ---
                                            echo '<span class="status-badge-na">-</span>';
                                        } else {
                                            if ($surat['total_disposisi'] == 0) {
                                                echo '<span class="status-badge status-pending">Belum Didisposisi</span>';
                                            } else {
                                                $total_selesai = (int) $surat['total_selesai'];
                                                $total_disposisi = (int) $surat['total_disposisi'];
                                                $status_class = ($total_selesai == $total_disposisi) ? 'status-verified' : 'status-pending';
                                                echo "<span class='status-badge $status_class'>{$total_selesai} / {$total_disposisi} Selesai</span>";
                                            }
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div> <?php include 'layout/footer.php'; ?>