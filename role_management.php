<?php
$currentPage = 'role_management';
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

// --- DAFTAR SEMUA MENU YANG BISA DIATUR ---
// Kunci (key) harus konsisten
$semua_menu = [
    'dashboard' => 'Dashboard',
    'surat_masuk' => 'Surat Masuk',
    'surat_keluar' => 'Surat Keluar',
    'arsip_surat' => 'Arsip Surat',
    'disposisi' => 'Disposisi',
    'manajemen_pengguna' => 'Manajemen Pengguna',
    'role_management' => 'Role Management',
    'manajemen_master_data' => 'Manajemen Master Data',
    'laporan' => 'Laporan',
    'log_aktifitas' => 'Log Aktifitas',
    'profil' => 'Profil' // (Profil sebaiknya selalu ada)
];
// Pisahkan menu Admin
$menu_admin = ['manajemen_pengguna', 'role_management', 'manajemen_master_data', 'log_aktifitas'];

// --- LOGIKA PENGAMBILAN DATA ---
$roles = [];
$hak_akses_role_ini = [];
$role_terpilih = null;
$id_role_terpilih = $_GET['role_id'] ?? null;

try {
    // Ambil semua role untuk dropdown
    $roles = $db->query("SELECT * FROM roles ORDER BY nama_role")->fetchAll(PDO::FETCH_ASSOC);

    if ($id_role_terpilih) {
        // Ambil nama role yang dipilih
        $stmt_role = $db->prepare("SELECT nama_role FROM roles WHERE id = ?");
        $stmt_role->execute([$id_role_terpilih]);
        $role_terpilih = $stmt_role->fetch(PDO::FETCH_ASSOC);

        // Ambil hak akses yang sudah ada untuk role tersebut
        $stmt_akses = $db->prepare("SELECT menu_key FROM role_menu_akses WHERE id_role = ?");
        $stmt_akses->execute([$id_role_terpilih]);
        $akses_raw = $stmt_akses->fetchAll(PDO::FETCH_COLUMN);
        // Ubah menjadi format [menu_key => true] agar mudah dicek di form
        $hak_akses_role_ini = array_flip($akses_raw);
    }
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data: ". $e->getMessage();
}

// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Manajemen Hak Akses (Role Management)</h2>
        </div>
        
        <?php
        if (isset($_SESSION['role_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['role_error']) . '</div>';
            unset($_SESSION['role_error']);
        }
        if (isset($_SESSION['role_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['role_success']) . '</div>';
            unset($_SESSION['role_success']);
        }
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>

        <div class="card">
            <div class="card-body">
                <form action="role_management.php" method="GET" class="form-master-inline">
                    <div class="form-group">
                        <label for="role_id">Pilih Role untuk Diatur</label>
                        <select id="role_id" name="role_id" onchange="this.form.submit()">
                            <option value="">-- Pilih Role --</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>" <?php echo ($id_role_terpilih == $role['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['nama_role']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($id_role_terpilih && $role_terpilih): ?>
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>Atur Hak Akses untuk Role: <?php echo htmlspecialchars($role_terpilih['nama_role']); ?></h3>
                </div>
                <div class="card-body">
                    <form action="proses_role_management.php" method="POST" class="form-container">
                        <input type="hidden" name="id_role" value="<?php echo $id_role_terpilih; ?>">
                        
                        <div class="form-group">
                            <label>Menu Utama</label>
                            <div class="checkbox-list">
                                <?php foreach ($semua_menu as $key => $label): ?>
                                    <?php if (!in_array($key, $menu_admin)): // Pisahkan menu non-admin ?>
                                        <div class="checkbox-item">
                                            <input type="checkbox" id="menu_<?php echo $key; ?>" name="menu_akses[]" value="<?php echo $key; ?>" 
                                                <?php echo (isset($hak_akses_role_ini[$key])) ? 'checked' : ''; ?>
                                                <?php echo ($key == 'profil') ? 'checked disabled' : ''; // 'Profil' wajib ada ?>
                                            >
                                            <label for="menu_<?php echo $key; ?>"><?php echo $label; ?></label>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Menu Manajemen Sistem (Khusus Admin)</label>
                            <div class="checkbox-list">
                                <?php foreach ($semua_menu as $key => $label): ?>
                                    <?php if (in_array($key, $menu_admin)): // Tampilkan menu admin ?>
                                        <div class="checkbox-item">
                                            <input type="checkbox" id="menu_<?php echo $key; ?>" name="menu_akses[]" value="<?php echo $key; ?>" 
                                                <?php echo (isset($hak_akses_role_ini[$key])) ? 'checked' : ''; ?>
                                                <?php echo ($id_role_terpilih == 1) ? 'checked disabled' : ''; // Admin wajib bisa akses ini ?>
                                            >
                                            <label for="menu_<?php echo $key; ?>"><?php echo $label; ?></label>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($id_role_terpilih == 1): ?>
                                <small>Role Admin otomatis memiliki semua hak akses.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="simpan_hak_akses" class="btn btn-primary" <?php echo ($id_role_terpilih == 1) ? 'disabled' : ''; ?>>
                                <span class="material-icons">save</span>
                                Simpan Hak Akses
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
    </main>
</div>
<style>
.checkbox-list {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr; /* 3 Kolom */
    gap: 10px;
    border: 1px solid var(--warna-border);
    padding: 15px;
    border-radius: 4px;
    max-height: 250px;
    overflow-y: auto;
}
.checkbox-item {
    display: flex;
    align-items: center;
}
.checkbox-item input[type="checkbox"] {
    width: auto;
    margin-right: 10px;
}
.checkbox-item label {
    margin-bottom: 0;
    font-weight: 400;
}
</style>

<?php include 'layout/footer.php'; ?>