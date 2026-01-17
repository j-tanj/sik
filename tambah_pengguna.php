<?php
$currentPage = 'manajemen_pengguna'; // Tetap highlight menu Manajemen Pengguna
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Login?
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check 2: Admin?
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    header('Location: index.php');
    exit;
}

include 'config/database.php';

// Ambil data untuk dropdown (sama seperti register.php)
try {
    $roles = $db->query("SELECT * FROM roles ORDER BY nama_role")->fetchAll(PDO::FETCH_ASSOC);
    $unit_kerja = $db->query("SELECT * FROM unit_kerja ORDER BY nama_unit")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data master: " . $e->getMessage());
}

// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <div class="content-header">
            <h2>Tambah Pengguna Baru</h2>
            <a href="manajemen_pengguna.php" class="btn btn-secondary">
                <span class="material-icons">arrow_back</span>
                Kembali ke Manajemen Pengguna
            </a>
        </div>

        <?php
        if (isset($_SESSION['user_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['user_error']) . '</div>';
            unset($_SESSION['user_error']);
        }
        ?>

        <div class="card">
            <div class="card-body">
                <form action="proses_pengguna.php" method="POST" class="form-container">
                    <input type="hidden" name="aksi" value="tambah_pengguna">

                    <div class="form-grid">
                        <div class="form-column">
                            <div class="form-group">
                                <label for="nama_lengkap">Nama Lengkap</label>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                            </div>
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" name="username" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email (Opsional)</label>
                                <input type="email" id="email" name="email">
                            </div>
                             <div class="form-group">
                                <label for="no_telp">No. Telepon (Opsional)</label>
                                <input type="text" id="no_telp" name="no_telp">
                            </div>
                        </div>

                        <div class="form-column">
                             <div class="form-group">
                                <label for="password">Password Awal</label>
                                <input type="password" id="password" name="password" required>
                            </div>
                            <div class="form-group">
                                <label for="id_role">Role / Peran</label>
                                <select id="id_role" name="id_role" required>
                                    <option value="">-- Pilih Role --</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>">
                                            <?php echo htmlspecialchars($role['nama_role']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="id_unit_kerja">Unit Kerja / Jabatan</label>
                                <select id="id_unit_kerja" name="id_unit_kerja" required>
                                    <option value="">-- Pilih Unit Kerja --</option>
                                    <?php foreach ($unit_kerja as $unit): ?>
                                        <option value="<?php echo $unit['id']; ?>">
                                            <?php echo htmlspecialchars($unit['nama_unit']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="is_verified">Status Verifikasi Awal</label>
                                <select id="is_verified" name="is_verified" required>
                                    <option value="1">Langsung Terverifikasi</option>
                                    <option value="0" selected>Menunggu Verifikasi</option>
                                </select>
                                <small>Jika "Menunggu Verifikasi", pengguna harus login & melengkapi profil dulu.</small>
                            </div>
                        </div>
                    </div> <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons">save</span>
                            Simpan Pengguna Baru
                        </button>
                        <button type="reset" class="btn btn-danger-outline">
                            <span class="material-icons">restart_alt</span>
                            Reset Form
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

</div>
<?php include 'layout/footer.php'; ?>