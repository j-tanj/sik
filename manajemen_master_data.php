<?php
$currentPage = 'manajemen_master_data';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Apakah sudah login?
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check 2: Apakah Admin (Role ID 1)?
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    header('Location: index.php');
    exit;
}

include 'config/database.php';

// --- LOGIKA TAB ---
$activeTab = $_GET['tab'] ?? 'kategori'; 

// --- LOGIKA READ (Mengambil Data) ---
$data_kategori = [];
$data_sifat = [];
$data_unit_kerja = [];
$data_instruksi = [];
$data_role = [];

if ($activeTab == 'kategori') {
    try {
        $stmt = $db->query("SELECT * FROM kategori_surat ORDER BY nama_kategori ASC");
        $data_kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['master_error'] = "Gagal mengambil data kategori: " . $e->getMessage();
    }
} 
else if ($activeTab == 'sifat') {
    try {
        $stmt = $db->query("SELECT * FROM sifat_surat ORDER BY nama_sifat ASC");
        $data_sifat = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['master_error'] = "Gagal mengambil data sifat surat: " . $e->getMessage();
    }
}
else if ($activeTab == 'unit_kerja') {
    try {
        $stmt = $db->query("SELECT * FROM unit_kerja ORDER BY nama_unit ASC");
        $data_unit_kerja = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['master_error'] = "Gagal mengambil data unit kerja: " . $e->getMessage();
    }
}
else if ($activeTab == 'instruksi') {
    try {
        $stmt = $db->query("SELECT * FROM instruksi_disposisi ORDER BY isi_instruksi ASC");
        $data_instruksi = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['master_error'] = "Gagal mengambil data instruksi: " . $e->getMessage();
    }
}
else if ($activeTab == 'role') {
    try {
        $stmt = $db->query("SELECT * FROM roles ORDER BY nama_role ASC");
        $data_role = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['master_error'] = "Gagal mengambil data role: " . $e->getMessage();
    }
}

// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Manajemen Master Data</h2>
        </div>

        <?php
        if (isset($_SESSION['master_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['master_error']) . '</div>';
            unset($_SESSION['master_error']);
        }
        if (isset($_SESSION['master_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['master_success']) . '</div>';
            unset($_SESSION['master_success']);
        }
        ?>

        <div class="tab-nav">
            <a href="?tab=kategori" class="tab-link <?php echo ($activeTab == 'kategori') ? 'active' : ''; ?>">
                Kategori Surat
            </a>
            <a href="?tab=sifat" class="tab-link <?php echo ($activeTab == 'sifat') ? 'active' : ''; ?>">
                Sifat Surat
            </a>
            <a href="?tab=unit_kerja" class="tab-link <?php echo ($activeTab == 'unit_kerja') ? 'active' : ''; ?>">
                Unit Kerja
            </a>
            <a href="?tab=instruksi" class="tab-link <?php echo ($activeTab == 'instruksi') ? 'active' : ''; ?>">
                Instruksi Disposisi
            </a>
            <a href="?tab=role" class="tab-link <?php echo ($activeTab == 'role') ? 'active' : ''; ?>">
                Role Pengguna
            </a>
        </div>

        <div class="tab-content">
            
            <?php if ($activeTab == 'kategori'): ?>
                <div class="card">
                    <div class="card-body">
                        <form action="proses_master_data.php" method="POST" class="form-master-inline">
                            <div class="form-group">
                                <label for="nama_kategori">Nama Kategori Baru</label>
                                <input type="text" id="nama_kategori" name="nama_kategori" required>
                            </div>
                            <button type="submit" name="tambah_kategori" class="btn btn-primary">
                                <span class="material-icons">add</span> Tambah
                            </button>
                        </form>
                        <hr class="form-separator">
                        <table class="data-table">
                            <thead>
                                <tr><th>Nama Kategori</th><th style="width: 150px;">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data_kategori)): ?>
                                    <tr><td colspan="2" style="text-align: center;">Data masih kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data_kategori as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_kategori']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-edit" onclick="showEditForm('kategori_<?php echo $item['id']; ?>')"><span class="material-icons">edit</span></button>
                                                    <a href="proses_master_data.php?hapus_kategori=1&id_kategori=<?php echo $item['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Apakah Anda yakin?');"><span class="material-icons">delete</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="kategori_<?php echo $item['id']; ?>_edit_form" class="edit-form-row" style="display: none;">
                                            <td colspan="2">
                                                <form action="proses_master_data.php" method="POST" class="form-edit-inline">
                                                    <input type="hidden" name="id_kategori" value="<?php echo $item['id']; ?>">
                                                    <div class="form-group">
                                                        <label for="edit_kategori_<?php echo $item['id']; ?>">Edit Kategori</label>
                                                        <input type="text" id="edit_kategori_<?php echo $item['id']; ?>" name="nama_kategori" value="<?php echo htmlspecialchars($item['nama_kategori']); ?>" required>
                                                    </div>
                                                    <div class="form-actions-inline">
                                                        <button type="submit" name="edit_kategori" class="btn btn-primary btn-sm">Simpan</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="hideEditForm('kategori_<?php echo $item['id']; ?>')">Batal</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($activeTab == 'sifat'): ?>
                <div class="card">
                    <div class="card-body">
                        <form action="proses_master_data.php" method="POST" class="form-master-inline">
                            <div class="form-group">
                                <label for="nama_sifat">Nama Sifat Baru</label>
                                <input type="text" id="nama_sifat" name="nama_sifat" required>
                            </div>
                            <button type="submit" name="tambah_sifat" class="btn btn-primary">
                                <span class="material-icons">add</span> Tambah
                            </button>
                        </form>
                        <hr class="form-separator">
                        <table class="data-table">
                            <thead>
                                <tr><th>Nama Sifat</th><th style="width: 150px;">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data_sifat)): ?>
                                    <tr><td colspan="2" style="text-align: center;">Data masih kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data_sifat as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_sifat']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-edit" onclick="showEditForm('sifat_<?php echo $item['id']; ?>')"><span class="material-icons">edit</span></button>
                                                    <a href="proses_master_data.php?hapus_sifat=1&id_sifat=<?php echo $item['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Apakah Anda yakin?');"><span class="material-icons">delete</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="sifat_<?php echo $item['id']; ?>_edit_form" class="edit-form-row" style="display: none;">
                                            <td colspan="2">
                                                <form action="proses_master_data.php" method="POST" class="form-edit-inline">
                                                    <input type="hidden" name="id_sifat" value="<?php echo $item['id']; ?>">
                                                    <div class="form-group">
                                                        <label for="edit_sifat_<?php echo $item['id']; ?>">Edit Sifat Surat</label>
                                                        <input type="text" id="edit_sifat_<?php echo $item['id']; ?>" name="nama_sifat" value="<?php echo htmlspecialchars($item['nama_sifat']); ?>" required>
                                                    </div>
                                                    <div class="form-actions-inline">
                                                        <button type="submit" name="edit_sifat" class="btn btn-primary btn-sm">Simpan</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="hideEditForm('sifat_<?php echo $item['id']; ?>')">Batal</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($activeTab == 'unit_kerja'): ?>
                <div class="card">
                    <div class="card-body">
                        <form action="proses_master_data.php" method="POST" class="form-master-inline">
                            <div class="form-group">
                                <label for="nama_unit">Nama Unit Kerja Baru</label>
                                <input type="text" id="nama_unit" name="nama_unit" required>
                            </div>
                            <button type="submit" name="tambah_unit_kerja" class="btn btn-primary">
                                <span class="material-icons">add</span> Tambah
                            </button>
                        </form>
                        <hr class="form-separator">
                        <table class="data-table">
                            <thead>
                                <tr><th>Nama Unit Kerja</th><th style="width: 150px;">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data_unit_kerja)): ?>
                                    <tr><td colspan="2" style="text-align: center;">Data masih kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data_unit_kerja as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_unit']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-edit" onclick="showEditForm('unit_<?php echo $item['id']; ?>')"><span class="material-icons">edit</span></button>
                                                    <a href="proses_master_data.php?hapus_unit_kerja=1&id_unit=<?php echo $item['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Apakah Anda yakin?');"><span class="material-icons">delete</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="unit_<?php echo $item['id']; ?>_edit_form" class="edit-form-row" style="display: none;">
                                            <td colspan="2">
                                                <form action="proses_master_data.php" method="POST" class="form-edit-inline">
                                                    <input type="hidden" name="id_unit" value="<?php echo $item['id']; ?>">
                                                    <div class="form-group">
                                                        <label for="edit_unit_<?php echo $item['id']; ?>">Edit Unit Kerja</label>
                                                        <input type="text" id="edit_unit_<?php echo $item['id']; ?>" name="nama_unit" value="<?php echo htmlspecialchars($item['nama_unit']); ?>" required>
                                                    </div>
                                                    <div class="form-actions-inline">
                                                        <button type="submit" name="edit_unit_kerja" class="btn btn-primary btn-sm">Simpan</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="hideEditForm('unit_<?php echo $item['id']; ?>')">Batal</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($activeTab == 'instruksi'): ?>
                <div class="card">
                    <div class="card-body">
                        <form action="proses_master_data.php" method="POST" class="form-master-inline">
                            <div class="form-group">
                                <label for="isi_instruksi">Isi Instruksi Baru</label>
                                <input type="text" id="isi_instruksi" name="isi_instruksi" required>
                            </div>
                            <button type="submit" name="tambah_instruksi" class="btn btn-primary">
                                <span class="material-icons">add</span> Tambah
                            </button>
                        </form>
                        <hr class="form-separator">
                        <table class="data-table">
                            <thead>
                                <tr><th>Isi Instruksi</th><th style="width: 150px;">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data_instruksi)): ?>
                                    <tr><td colspan="2" style="text-align: center;">Data masih kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data_instruksi as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['isi_instruksi']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-edit" onclick="showEditForm('instruksi_<?php echo $item['id']; ?>')"><span class="material-icons">edit</span></button>
                                                    <a href="proses_master_data.php?hapus_instruksi=1&id_instruksi=<?php echo $item['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Apakah Anda yakin?');"><span class="material-icons">delete</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="instruksi_<?php echo $item['id']; ?>_edit_form" class="edit-form-row" style="display: none;">
                                            <td colspan="2">
                                                <form action="proses_master_data.php" method="POST" class="form-edit-inline">
                                                    <input type="hidden" name="id_instruksi" value="<?php echo $item['id']; ?>">
                                                    <div class="form-group">
                                                        <label for="edit_instruksi_<?php echo $item['id']; ?>">Edit Instruksi</label>
                                                        <input type="text" id="edit_instruksi_<?php echo $item['id']; ?>" name="isi_instruksi" value="<?php echo htmlspecialchars($item['isi_instruksi']); ?>" required>
                                                    </div>
                                                    <div class="form-actions-inline">
                                                        <button type="submit" name="edit_instruksi" class="btn btn-primary btn-sm">Simpan</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="hideEditForm('instruksi_<?php echo $item['id']; ?>')">Batal</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($activeTab == 'role'): ?>
                <div class="card">
                    <div class="card-body">
                        <form action="proses_master_data.php" method="POST" class="form-master-inline">
                            <div class="form-group">
                                <label for="nama_role">Nama Role Baru</label>
                                <input type="text" id="nama_role" name="nama_role" required>
                            </div>
                            <button type="submit" name="tambah_role" class="btn btn-primary">
                                <span class="material-icons">add</span> Tambah
                            </button>
                        </form>
                        <hr class="form-separator">
                        <table class="data-table">
                            <thead>
                                <tr><th>Nama Role</th><th style="width: 150px;">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($data_role)): ?>
                                    <tr><td colspan="2" style="text-align: center;">Data masih kosong.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data_role as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_role']); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-icon btn-edit" onclick="showEditForm('role_<?php echo $item['id']; ?>')"><span class="material-icons">edit</span></button>
                                                    <a href="proses_master_data.php?hapus_role=1&id_role=<?php echo $item['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Apakah Anda yakin? Menghapus role bisa berbahaya.');"><span class="material-icons">delete</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="role_<?php echo $item['id']; ?>_edit_form" class="edit-form-row" style="display: none;">
                                            <td colspan="2">
                                                <form action="proses_master_data.php" method="POST" class="form-edit-inline">
                                                    <input type="hidden" name="id_role" value="<?php echo $item['id']; ?>">
                                                    <div class="form-group">
                                                        <label for="edit_role_<?php echo $item['id']; ?>">Edit Role</label>
                                                        <input type="text" id="edit_role_<?php echo $item['id']; ?>" name="nama_role" value="<?php echo htmlspecialchars($item['nama_role']); ?>" required>
                                                    </div>
                                                    <div class="form-actions-inline">
                                                        <button type="submit" name="edit_role" class="btn btn-primary btn-sm">Simpan</button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="hideEditForm('role_<?php echo $item['id']; ?>')">Batal</button>
                                                    </div>
                                                </form>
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
</div>

<script>
function showEditForm(rowId) {
    // Sembunyikan semua form edit lain
    var allEditForms = document.querySelectorAll('.edit-form-row');
    allEditForms.forEach(function(form) {
        form.style.display = 'none';
    });
    // Tampilkan form yang diminta
    document.getElementById(rowId + '_edit_form').style.display = 'table-row';
}
function hideEditForm(rowId) {
    document.getElementById(rowId + '_edit_form').style.display = 'none';
}
</script>

<?php include 'layout/footer.php'; ?>