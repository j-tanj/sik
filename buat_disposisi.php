<?php
$currentPage = 'disposisi';
include 'utils/auth_check.php';
check_menu_access($currentPage);
// Check 1: Login & Verifikasi?
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}
// Check 2: Admin (1) atau Pimpinan (2)?
if ($_SESSION['id_role'] != 1 && $_SESSION['id_role'] != 2) {
    $_SESSION['disposisi_error'] = "Anda tidak memiliki hak akses untuk membuat disposisi.";
    header('Location: disposisi.php');
    exit;
}
include 'config/database.php';
// Check 3: Apakah ID surat ada di URL?
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['disposisi_error'] = "ID Surat tidak valid.";
    header('Location: disposisi.php');
    exit;
}
$id_surat = $_GET['id'];
// Ambil data surat yang akan didisposisi
try {
    $stmt_surat = $db->prepare("SELECT nomor_surat, judul_surat, asal_surat, tanggal_diterima FROM surat_masuk WHERE id = ? AND status = 'Diterima'");
    $stmt_surat->execute([$id_surat]);
    $surat = $stmt_surat->fetch(PDO::FETCH_ASSOC);
    if (!$surat) {
        $_SESSION['disposisi_error'] = "Surat tidak ditemukan atau sudah didisposisikan.";
        header('Location: disposisi.php');
        exit;
    }
    $unit_kerja = $db->query("SELECT * FROM unit_kerja ORDER BY nama_unit")->fetchAll(PDO::FETCH_ASSOC);
    $instruksi = $db->query("SELECT * FROM instruksi_disposisi ORDER BY isi_instruksi")->fetchAll(PDO::FETCH_ASSOC);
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
            <h2>Buat Disposisi Baru</h2>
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
        ?>
        <div class="detail-layout">
            <div class="detail-data-card">
                <div class="card">
                    <div class="card-header">
                        <h3>Formulir Disposisi</h3>
                    </div>
                    <div class="card-body">
                        <form action="proses_disposisi.php" method="POST" enctype="multipart/form-data" class="form-container validate-file-size">
                            <input type="hidden" name="id_surat_masuk" value="<?php echo $id_surat; ?>">
                            <input type="hidden" name="MAX_FILE_SIZE" value="20971520" /> <div class="form-group">
                                <label>Teruskan ke Unit / Jabatan (Pilih satu atau lebih)</label>
                                <div class="checkbox-list">
                                    <?php foreach ($unit_kerja as $unit): ?>
                                        <div class="checkbox-item">
                                            <input type="checkbox" id="unit_<?php echo $unit['id']; ?>" name="tujuan_unit_ids[]" value="<?php echo $unit['id']; ?>">
                                            <label for="unit_<?php echo $unit['id']; ?>"><?php echo htmlspecialchars($unit['nama_unit']); ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Instruksi Cepat (Pilih salah satu)</label>
                                <div class="instruksi-list">
                                    <?php foreach ($instruksi as $item): ?>
                                        <div class="instruksi-item">
                                            <input type="radio" id="instruksi_<?php echo $item['id']; ?>" name="id_instruksi" value="<?php echo $item['id']; ?>">
                                            <label for="instruksi_<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['isi_instruksi']); ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="catatan_disposisi">Catatan / Keterangan</label>
                                <textarea id="catatan_disposisi" name="catatan_disposisi" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="file_lampiran_disposisi">Lampiran Disposisi (Opsional, PDF Saja, Max 20MB)</label>
                                <input type="file" id="file_lampiran_disposisi" name="file_lampiran_disposisi" accept=".pdf">
                            </div>
                            <div class="form-actions">
                                <button type="submit" name="kirim_disposisi" class="btn btn-primary">
                                    <span class="material-icons">send</span>
                                    Kirim Disposisi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div> <div class="detail-file-viewer">
                <div class="card">
                    <div class="card-header">
                        <h3>Informasi Surat yang Akan Didisposisi</h3>
                    </div>
                    <div class="card-body">
                         <ul class="detail-list">
                            <li><strong>Judul / Perihal:</strong> <span><?php echo htmlspecialchars($surat['judul_surat']); ?></span></li>
                            <li><strong>Nomor Surat:</strong> <span><?php echo htmlspecialchars($surat['nomor_surat']); ?></span></li>
                            <li><strong>Asal Surat:</strong> <span><?php echo htmlspecialchars($surat['asal_surat']); ?></span></li>
                            <li><strong>Tanggal Diterima:</strong> <span><?php echo date('d M Y', strtotime($surat['tanggal_diterima'])); ?></span></li>
                        </ul>
                    </div>
                </div>
            </div> </div> </main>
</div>
<style>
.checkbox-list { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; border: 1px solid var(--warna-border); padding: 15px; border-radius: 4px; max-height: 200px; overflow-y: auto; }
.checkbox-item { display: flex; align-items: center; }
.checkbox-item input[type="checkbox"] { width: auto; margin-right: 10px; }
.checkbox-item label { margin-bottom: 0; font-weight: 400; }
</style>
<?php include 'layout/footer.php'; ?>