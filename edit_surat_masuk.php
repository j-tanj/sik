<?php
$currentPage = 'surat_masuk';
include 'utils/auth_check.php';
check_menu_access($currentPage);
// Check 1: Login & Verifikasi?
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}
include 'config/database.php';
// Check 2: Apakah ID surat untuk diedit ada di URL?
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['surat_error'] = "ID Surat Masuk tidak valid.";
    header('Location: surat_masuk.php');
    exit;
}
$id_surat_edit = $_GET['id'];
// Ambil data surat yang akan diedit
try {
    $stmt_surat = $db->prepare("SELECT * FROM surat_masuk WHERE id = ?");
    $stmt_surat->execute([$id_surat_edit]);
    $surat_edit = $stmt_surat->fetch(PDO::FETCH_ASSOC);
    if (!$surat_edit) {
        $_SESSION['surat_error'] = "Surat Masuk tidak ditemukan.";
        header('Location: surat_masuk.php');
        exit;
    }
    $kategori = $db->query("SELECT * FROM kategori_surat ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);
    $sifat = $db->query("SELECT * FROM sifat_surat ORDER BY nama_sifat")->fetchAll(PDO::FETCH_ASSOC);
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
            <h2>Edit Surat Masuk: <?php echo htmlspecialchars($surat_edit['nomor_surat']); ?></h2>
            <a href="surat_masuk.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali ke Daftar Surat Masuk
            </a>
        </div>
        <?php
        if (isset($_SESSION['surat_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['surat_error']) . '</div>';
            unset($_SESSION['surat_error']);
        }
        ?>
        <div class="card">
            <div class="card-body">
                <form action="proses_surat_masuk.php" method="POST" enctype="multipart/form-data" class="form-container validate-file-size">
                    <input type="hidden" name="aksi" value="edit_surat">
                    <input type="hidden" name="id_surat" value="<?php echo $surat_edit['id']; ?>">
                    <input type="hidden" name="file_lama" value="<?php echo htmlspecialchars($surat_edit['file_surat']); ?>">
                    <input type="hidden" name="MAX_FILE_SIZE" value="20971520" /> <div class="form-grid">
                        <div class="form-column">
                            <div class="form-group">
                                <label for="judul_surat">Judul / Perihal Surat</label>
                                <input type="text" id="judul_surat" name="judul_surat" value="<?php echo htmlspecialchars($surat_edit['judul_surat']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="nomor_surat">Nomor Surat</label>
                                <input type="text" id="nomor_surat" name="nomor_surat" value="<?php echo htmlspecialchars($surat_edit['nomor_surat']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="asal_surat">Asal Surat / Pengirim</label>
                                <input type="text" id="asal_surat" name="asal_surat" value="<?php echo htmlspecialchars($surat_edit['asal_surat']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="file_surat">Upload File Baru (Max 20MB, Kosongkan jika tdk diubah)</label>
                                <input type="file" id="file_surat" name="file_surat" accept=".pdf,.doc,.docx">
                                <small>File saat ini: <a href="uploads/surat_masuk/<?php echo htmlspecialchars($surat_edit['file_surat']); ?>" target="_blank"><?php echo htmlspecialchars($surat_edit['file_surat']); ?></a></small>
                            </div>
                        </div>
                        <div class="form-column">
                            <div class="form-group">
                                <label for="tanggal_surat">Tanggal Surat</label>
                                <input type="date" id="tanggal_surat" name="tanggal_surat" value="<?php echo htmlspecialchars($surat_edit['tanggal_surat']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_diterima">Tanggal Diterima</label>
                                <input type="date" id="tanggal_diterima" name="tanggal_diterima" value="<?php echo htmlspecialchars($surat_edit['tanggal_diterima']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="id_kategori">Kategori Surat</label>
                                <select id="id_kategori" name="id_kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($kategori as $item): ?>
                                        <option value="<?php echo $item['id']; ?>" <?php echo ($surat_edit['id_kategori'] == $item['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($item['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="id_sifat">Sifat Surat</label>
                                <select id="id_sifat" name="id_sifat" required>
                                    <option value="">-- Pilih Sifat --</option>
                                    <?php foreach ($sifat as $item): ?>
                                        <option value="<?php echo $item['id']; ?>" <?php echo ($surat_edit['id_sifat'] == $item['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($item['nama_sifat']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div> <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons">save</span>
                            Simpan Perubahan
                        </button>
                         <a href="surat_masuk.php" class="btn btn-secondary">
                             <span class="material-icons">cancel</span>
                             Batal
                         </a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<?php include 'layout/footer.php'; ?>