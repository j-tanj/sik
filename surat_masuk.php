<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'surat_masuk';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// (Sisa file tetap sama)
include 'config/database.php';
include 'layout/header.php';
include 'layout/sidebar.php';

$daftar_surat = [];
try {
    $stmt = $db->query(
        "SELECT sm.*, u.nama_lengkap as nama_penerima 
         FROM surat_masuk sm
         LEFT JOIN users u ON sm.id_penerima = u.id
         ORDER BY sm.tanggal_diterima DESC, sm.created_at DESC"
    );
    $daftar_surat = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data surat masuk: " . $e->getMessage();
}
?>
<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <div class="content-header">
            <h2>Manajemen Surat Masuk</h2>
            <a href="surat_masuk_tambah.php" class="btn btn-primary">
                <span class="material-icons">add</span>
                Tambah Surat Masuk
            </a>
        </div>
        <?php
        if (isset($_SESSION['surat_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['surat_success']) . '</div>';
            unset($_SESSION['surat_success']);
        }
        if (isset($_SESSION['surat_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['surat_error']) . '</div>';
            unset($_SESSION['surat_error']);
        }
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>
        <div class="card">
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nomor Surat</th>
                            <th>Judul Surat</th>
                            <th>Asal Surat</th>
                            <th>Tanggal Diterima</th>
                            <th>Status</th>
                            <th style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_surat)): ?>
                            <tr><td colspan="6" style="text-align: center;">Belum ada data surat masuk.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftar_surat as $surat): 
                                $file_path = 'uploads/surat_masuk/' . htmlspecialchars($surat['file_surat']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['asal_surat']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($surat['tanggal_diterima'])); ?></td>
                                    <td>
                                        <span class="status-badge status-pending"><?php echo htmlspecialchars($surat['status']); ?></span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="detail_surat_masuk.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-view" title="Lihat Detail (Metadata)">
                                                <span class="material-icons">visibility</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" target="_blank" class="btn-icon btn-preview" title="Preview File">
                                                <span class="material-icons">find_in_page</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" class="btn-icon btn-download" title="Download File" download>
                                                <span class="material-icons">download</span>
                                            </a>
                                            <a href="edit_surat_masuk.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-edit" title="Edit Surat">
                                                <span class="material-icons">edit</span>
                                            </a>
                                            <a href="proses_surat_masuk.php?hapus_surat=1&id=<?php echo $surat['id']; ?>" class="btn-icon btn-delete" title="Hapus Surat" onclick="return confirm('Apakah Anda yakin ingin menghapus surat masuk ini beserta filenya?');">
                                                <span class="material-icons">delete</span>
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
    </main>
</div>
<style>
.btn-view { color: #0288D1; }
.btn-view:hover { background-color: #E1F5FE; }
.btn-preview { color: #6A1B9A; }
.btn-preview:hover { background-color: #F3E5F5; }
.btn-download { color: #37474F; }
.btn-download:hover { background-color: #ECEFF1; }
.btn-disposisi { color: #FF6F00; }
.btn-disposisi:hover { background-color: #FFF8E1; }
.data-table .action-buttons { display: flex; gap: 4px; flex-wrap: wrap; }
</style>
<?php include 'layout/footer.php'; ?>