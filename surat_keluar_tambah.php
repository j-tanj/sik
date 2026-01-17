<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'surat_keluar';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// 2. Muat Database
include 'config/database.php';

// 3. Ambil Data Master untuk Dropdown
try {
    $kategori = $db->query("SELECT * FROM kategori_surat ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);
    $sifat = $db->query("SELECT * FROM sifat_surat ORDER BY nama_sifat")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data master: " . $e->getMessage());
}

// 4. Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">

    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        
        <?php
        if (isset($_SESSION['surat_keluar_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['surat_keluar_error']) . '</div>';
            unset($_SESSION['surat_keluar_error']);
        }
        ?>

        <div class="content-header">
            <h2>Buat Surat Keluar Baru</h2>
            <a href="surat_keluar.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="proses_surat_keluar.php" method="POST" enctype="multipart/form-data" class="form-container validate-file-size">
                    <input type="hidden" name="MAX_FILE_SIZE" value="20971520" /> <input type="hidden" name="aksi" value="tambah_surat_keluar">

                    <div class="form-grid">
                        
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
                                <label for="tujuan_surat">Tujuan Surat</label>
                                <input type="text" id="tujuan_surat" name="tujuan_surat" required>
                            </div>
                            
                             <div class="form-group">
                                <label for="catatan">Catatan (Opsional)</label>
                                <textarea id="catatan" name="catatan" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="form-column">
                            <div class="form-group">
                                <label for="tanggal_kirim">Tanggal Kirim</label>
                                <input type="date" id="tanggal_kirim" name="tanggal_kirim" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="id_kategori">Kategori Surat</label>
                                <select id="id_kategori" name="id_kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($kategori as $item): ?>
                                        <option value="<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['nama_kategori']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="id_sifat">Sifat Surat</label>
                                <select id="id_sifat" name="id_sifat" required>
                                    <option value="">-- Pilih Sifat --</option>
                                    <?php foreach ($sifat as $item): ?>
                                        <option value="<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['nama_sifat']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="file_surat">Upload File Surat (PDF, Max 20MB)</label>
                                <input type="file" id="file_surat" name="file_surat" accept=".pdf" required>
                                <small>Sesuai rancangan, hanya file PDF.</small>
                            </div>
                        </div>
                    </div> <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons">save</span>
                            Simpan Surat Keluar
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

</div> <?php
// Muat Footer
include 'layout/footer.php';
?>