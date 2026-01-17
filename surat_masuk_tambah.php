<?php
// 1. Set $currentPage
$currentPage = 'surat_masuk';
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
// 4. Muat Database
include 'config/database.php';
// 5. Ambil Data Master untuk Dropdown
try {
    $kategori = $db->query("SELECT * FROM kategori_surat ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);
    $sifat = $db->query("SELECT * FROM sifat_surat ORDER BY nama_sifat")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data master: " . $e->getMessage());
}
// 6. Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <?php
        if (isset($_SESSION['surat_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['surat_error']) . '</div>';
            unset($_SESSION['surat_error']);
        }
        ?>
        <div class="content-header">
            <h2>Tambah Surat Masuk Baru</h2>
            <a href="surat_masuk.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali
            </a>
        </div>
        <div class="card">
            <div class="card-body">
                <form action="proses_surat_masuk.php" method="POST" enctype="multipart/form-data" class="form-container validate-file-size">
                    <input type="hidden" name="aksi" value="tambah_surat">
                    <input type="hidden" name="MAX_FILE_SIZE" value="20971520" /> <div class="form-grid">
                        <div class="form-column">
                            <div class="form-group">
                                <label for="judul_surat">Judul / Perihal Surat</label>
                                <input type="text" id="judul_surat" name="judul_surat" required>
                            </div>
                            <div class="form-group">
                                <label for="nomor_surat">Nomor Surat</label>
                                <input type="text" id="nomor_surat" name="nomor_surat" required>
                            </div>
                            <div class="form-group">
                                <label for="asal_surat">Asal Surat / Pengirim</label>
                                <input type="text" id="asal_surat" name="asal_surat" required>
                            </div>
                            <div class="form-group">
                                <label for="file_surat">Upload File Surat (PDF, DOC, DOCX, Max 20MB)</label>
                                <input type="file" id="file_surat" name="file_surat" accept=".pdf,.doc,.docx" required>
                            </div>
                        </div>
                        <div class="form-column">
                            <div class="form-group">
                                <label for="tanggal_surat">Tanggal Surat (di dalam surat)</label>
                                <input type="date" id="tanggal_surat" name="tanggal_surat" required>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_diterima">Tanggal Diterima (oleh Anda)</label>
                                <input type="date" id="tanggal_diterima" name="tanggal_diterima" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="id_kategori">Kategori Surat</label>
                                <select id="id_kategori" name="id_kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($kategori as $item): ?>
                                        <option value="<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="id_sifat">Sifat Surat</label>
                                <select id="id_sifat" name="id_sifat" required>
                                    <option value="">-- Pilih Sifat --</option>
                                    <?php foreach ($sifat as $item): ?>
                                        <option value="<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['nama_sifat']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div> <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons">save</span>
                            Simpan Surat
                        </button>
                        <button type="reset" class="btn btn-danger-outline">
                            <span class="material-icons">restart_alt</span>
                            Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<?php include 'layout/footer.php'; ?>