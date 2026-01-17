<?php
$currentPage = 'manajemen_pengguna'; // Tetap highlight menu Manajemen Pengguna
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Login?
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check 2: Admin? (PERBAIKAN DI SINI)
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) { // <-- Kurung tutup ditambahkan
    header('Location: index.php');
    exit;
}

include 'config/database.php';

// Check 3: Apakah ID pengguna untuk diedit ada di URL?
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['user_error'] = "ID Pengguna tidak valid.";
    header('Location: manajemen_pengguna.php?tab=semua');
    exit;
}
$id_user_edit = $_GET['id'];

// Ambil data pengguna yang akan diedit
try {
    $stmt_user = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_user->execute([$id_user_edit]);
    $user_edit = $stmt_user->fetch(PDO::FETCH_ASSOC);

    // Jika pengguna tidak ditemukan
    if (!$user_edit) {
        $_SESSION['user_error'] = "Pengguna tidak ditemukan.";
        header('Location: manajemen_pengguna.php?tab=semua');
        exit;
    }

    // Ambil data master untuk dropdown
    $roles = $db->query("SELECT * FROM roles ORDER BY nama_role")->fetchAll(PDO::FETCH_ASSOC);
    $unit_kerja = $db->query("SELECT * FROM unit_kerja ORDER BY nama_unit")->fetchAll(PDO::FETCH_ASSOC);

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
            <h2>Edit Pengguna: <?php echo htmlspecialchars($user_edit['username']); ?></h2>
            <a href="manajemen_pengguna.php?tab=semua" class="btn btn-secondary">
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
                    <input type="hidden" name="aksi" value="edit_pengguna">
                    <input type="hidden" name="id_user" value="<?php echo $user_edit['id']; ?>">

                    <div class="form-grid">
                        <div class="form-column">
                            <div class="form-group">
                                <label for="nama_lengkap">Nama Lengkap</label>
                                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user_edit['nama_lengkap']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_edit['username']); ?>" readonly disabled>
                                <small>Username tidak dapat diubah.</small>
                            </div>
                            <div class="form-group">
                                <label for="email">Email (Opsional)</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_edit['email'] ?? ''); ?>">
                            </div>
                             <div class="form-group">
                                <label for="no_telp">No. Telepon (Opsional)</label>
                                <input type="text" id="no_telp" name="no_telp" value="<?php echo htmlspecialchars($user_edit['no_telp'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-column">
                             <div class="form-group">
                                <label for="password">Password Baru (Kosongkan jika tidak ingin mengubah)</label>
                                <input type="password" id="password" name="password">
                                <small>Jika diisi, password pengguna akan direset.</small>
                            </div>
                            <div class="form-group">
                                <label for="id_role">Role / Peran</label>
                                <select id="id_role" name="id_role" required>
                                    <option value="">-- Pilih Role --</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>" <?php echo ($user_edit['id_role'] == $role['id']) ? 'selected' : ''; ?>>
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
                                        <option value="<?php echo $unit['id']; ?>" <?php echo ($user_edit['id_unit_kerja'] == $unit['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($unit['nama_unit']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="is_verified">Status Verifikasi</label>
                                <select id="is_verified" name="is_verified" required>
                                    <option value="1" <?php echo ($user_edit['is_verified'] == 1) ? 'selected' : ''; ?>>Terverifikasi</option>
                                    <option value="0" <?php echo ($user_edit['is_verified'] == 0) ? 'selected' : ''; ?>>Belum Diverifikasi</option>
                                </select>
                            </div>
                        </div>
                    </div> <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons">save</span>
                            Simpan Perubahan
                        </button>
                         <a href="manajemen_pengguna.php?tab=semua" class="btn btn-secondary">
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