<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
// Kita gunakan hak akses 'arsip_surat' karena fungsinya mirip
$currentPage = 'arsip_surat';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// 2. Muat Database
include 'config/database.php';

// --- LOGIKA PENCARIAN ---
$search_query = $_GET['q'] ?? null; // Ambil kata kunci dari URL
$hasil_pencarian = [];
$fetch_error = null;

if (!empty($search_query)) {
    try {
        $search_term = "%{$search_query}%";
        
        // --- (SQL GABUNGAN / UNION) ---
        // Sesuai permintaan: mencari di kedua tabel (Surat Masuk & Surat Keluar)
        $sql = "(SELECT 
                    id, judul_surat, nomor_surat, asal_surat AS pihak_terkait, 
                    tanggal_diterima AS tanggal_relevan, file_surat, 
                    'Masuk' AS tipe_surat, 
                    'surat_masuk' AS path_prefix, 
                    'detail_surat_masuk.php' AS detail_link, 
                    'masuk' AS share_tipe
                FROM surat_masuk
                WHERE (judul_surat LIKE :q1 OR nomor_surat LIKE :q2 OR asal_surat LIKE :q3))
                
                UNION
                
                (SELECT 
                    id, judul_surat, nomor_surat, tujuan_surat AS pihak_terkait, 
                    tanggal_kirim AS tanggal_relevan, file_surat, 
                    'Keluar' AS tipe_surat, 
                    'surat_keluar' AS path_prefix, 
                    'detail_surat_keluar.php' AS detail_link, 
                    'keluar' AS share_tipe
                FROM surat_keluar
                WHERE (judul_surat LIKE :q4 OR nomor_surat LIKE :q5 OR tujuan_surat LIKE :q6))
                
                ORDER BY tanggal_relevan DESC
                LIMIT 50"; // Batasi 50 hasil untuk performa
        
        $stmt = $db->prepare($sql);
        // Bind parameter yang sama ke semua placeholder
        $stmt->bindParam(':q1', $search_term);
        $stmt->bindParam(':q2', $search_term);
        $stmt->bindParam(':q3', $search_term);
        $stmt->bindParam(':q4', $search_term);
        $stmt->bindParam(':q5', $search_term);
        $stmt->bindParam(':q6', $search_term);
        
        $stmt->execute();
        $hasil_pencarian = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $fetch_error = "Gagal melakukan pencarian: " . $e->getMessage();
    }
}
// --- AKHIR LOGIKA PENCARIAN ---

// 3. Muat Tampilan
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">

    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        
        <div class="content-header">
            <h2>Pencarian Global</h2>
            <form action="pencarian.php" method="GET" class="form-filter-inline">
                 <div class="form-group">
                    <label for="q">Kata Kunci Pencarian</label>
                    <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($search_query ?? ''); ?>" placeholder="Masukkan Nomor, Judul, Asal/Tujuan..." style="min-width: 300px;" required>
                </div>
                <button type="submit" class="btn btn-primary">
                    <span class="material-icons">search</span> Cari
                </button>
            </form>
        </div>

        <?php if ($fetch_error): ?>
             <div class="profil-error"><?php echo htmlspecialchars($fetch_error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <?php if (!empty($search_query)): ?>
                    <h3>Menampilkan <?php echo count($hasil_pencarian); ?> hasil untuk "<?php echo htmlspecialchars($search_query); ?>"</h3>
                <?php else: ?>
                    <h3>Silakan masukkan kata kunci untuk memulai pencarian.</h3>
                <?php endif; ?>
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
                            <th style="width: 150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hasil_pencarian) && !empty($search_query)): ?>
                            <tr><td colspan="6" style="text-align: center;">Tidak ada surat yang ditemukan.</td></tr>
                        <?php elseif (!empty($hasil_pencarian)): ?>
                            <?php foreach ($hasil_pencarian as $surat): 
                                $file_path = 'uploads/' . $surat['path_prefix'] . '/' . htmlspecialchars($surat['file_surat']);
                            ?>
                                <tr>
                                    <td>
                                        <span class="status-badge <?php echo ($surat['tipe_surat'] == 'Masuk') ? 'status-pending' : 'status-verified'; ?>">
                                            <?php echo htmlspecialchars($surat['tipe_surat']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['pihak_terkait']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($surat['tanggal_relevan'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-icon btn-share" title="Bagikan Link Cepat" 
                                                    data-id-surat="<?php echo $surat['id']; ?>" 
                                                    data-tipe-surat="<?php echo $surat['share_tipe']; ?>">
                                                <span class="material-icons">share</span>
                                            </button>
                                            <a href="<?php echo $surat['detail_link']; ?>?id=<?php echo $surat['id']; ?>" class="btn-icon btn-view" title="Lihat Detail Riwayat">
                                                <span class="material-icons">visibility</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" target="_blank" class="btn-icon btn-preview" title="Preview File">
                                                <span class="material-icons">find_in_page</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" class="btn-icon btn-download" title="Download File" download>
                                                <span class="material-icons">download</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                             <tr><td colspan="6" style="text-align: center;">Masukkan kata kunci untuk memulai pencarian.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</div> <?php include 'layout/footer.php'; ?>