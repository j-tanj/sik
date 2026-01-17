<?php
$currentPage = 'manajemen_pengguna';
include 'utils/auth_check.php';
check_menu_access($currentPage);

// Check 1: Apakah sudah login?
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check 2: Apakah Admin (Role ID 1)?
if (!isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    // Jika bukan Admin, tendang ke dashboard
    header('Location: index.php');
    exit;
}

include 'config/database.php';

// --- LOGIKA TAB ---
$activeTab = $_GET['tab'] ?? 'verifikasi'; // Default ke tab 'verifikasi'

// --- LOGIKA READ (Mengambil Data) ---
$daftar_pengguna = [];
$sql_query = "";

// Query JOIN untuk mengambil data lengkap
$query_base = "SELECT
                    u.id, u.nama_lengkap, u.username, u.email, u.is_verified,
                    r.nama_role,
                    uk.nama_unit
                FROM
                    users u
                LEFT JOIN
                    roles r ON u.id_role = r.id
                LEFT JOIN
                    unit_kerja uk ON u.id_unit_kerja = uk.id";

if ($activeTab == 'verifikasi') {
    $sql_query = $query_base . " WHERE u.is_verified = 0 ORDER BY u.created_at DESC";
} else { // 'semua'
    $activeTab = 'semua'; // Pastikan tab 'semua' aktif jika bukan 'verifikasi'
    $sql_query = $query_base . " ORDER BY u.nama_lengkap ASC";
}

try {
    $stmt = $db->query($sql_query);
    $daftar_pengguna = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['user_error'] = "Gagal mengambil data pengguna: " . $e->getMessage();
}


// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <div class="content-header">
            <h2>Manajemen Pengguna</h2>
            <a href="tambah_pengguna.php" class="btn btn-primary">
                <span class="material-icons">add</span>
                Tambah Pengguna
            </a>
        </div>

        <?php
        if (isset($_SESSION['user_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['user_error']) . '</div>';
            unset($_SESSION['user_error']);
        }
        if (isset($_SESSION['user_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['user_success']) . '</div>';
            unset($_SESSION['user_success']);
        }
        ?>

        <div class="tab-nav">
            <a href="?tab=verifikasi" class="tab-link <?php echo ($activeTab == 'verifikasi') ? 'active' : ''; ?>">
                Menunggu Verifikasi
                (<?php
                // Hitung jumlah yang menunggu verifikasi secara terpisah agar akurat
                if ($activeTab == 'verifikasi') {
                    echo count($daftar_pengguna);
                } else {
                    try {
                        $stmt_count = $db->query("SELECT COUNT(*) FROM users WHERE is_verified = 0");
                        echo $stmt_count->fetchColumn();
                    } catch (PDOException $e) { echo '?'; }
                }
                ?>)
            </a>
            <a href="?tab=semua" class="tab-link <?php echo ($activeTab == 'semua') ? 'active' : ''; ?>">
                Semua Pengguna
            </a>
        </div>

        <div class="tab-content">

            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th>Username / Email</th>
                                <th>Role</th>
                                <th>Unit Kerja</th>
                                <?php if($activeTab == 'semua'): ?>
                                    <th>Status</th>
                                <?php endif; ?>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_pengguna)): ?>
                                <tr>
                                    <td colspan="<?php echo ($activeTab == 'semua') ? '6' : '5'; ?>" style="text-align: center;">
                                        <?php if ($activeTab == 'verifikasi'): ?>
                                            Tidak ada pengguna yang menunggu verifikasi.
                                        <?php else: ?>
                                            Data pengguna masih kosong.
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar_pengguna as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($user['username']); ?><br>
                                            <small><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['nama_role'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($user['nama_unit'] ?? 'N/A'); ?></td>

                                        <?php if($activeTab == 'semua'): ?>
                                            <td>
                                                <?php if($user['is_verified']): ?>
                                                    <span class="status-badge status-verified">Terverifikasi</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-pending">Belum Verifikasi</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>

                                        <td>
                                            <div class="action-buttons">
                                                <?php if($activeTab == 'verifikasi'): ?>
                                                    <a href="proses_pengguna.php?verifikasi=1&id_user=<?php echo $user['id']; ?>&tab_asal=verifikasi"
                                                       class="btn-icon btn-verify" title="Verifikasi Pengguna Ini"
                                                       onclick="return confirm('Apakah Anda yakin ingin memverifikasi pengguna ini?');">
                                                        <span class="material-icons">check_circle</span>
                                                    </a>
                                                
                                                    <?php else: // Hanya muncul di tab 'semua' ?>
    <a href="edit_pengguna.php?id=<?php echo $user['id']; ?>" class="btn-icon btn-edit" title="Edit Pengguna">
        <span class="material-icons">edit</span>
    </a>
<?php endif; ?>

                                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                    <button class="btn-icon btn-delete" title="Anda tidak dapat menghapus diri sendiri" disabled>
                                                        <span class="material-icons">delete_disabled</span>
                                                    </button>
                                                <?php else: ?>
                                                    <a href="proses_pengguna.php?hapus=1&id_user=<?php echo $user['id']; ?>&tab_asal=<?php echo $activeTab; ?>"
                                                       class="btn-icon btn-delete" title="Hapus Pengguna"
                                                       onclick="return confirm('PERINGATAN: Menghapus pengguna tidak dapat dibatalkan. Lanjutkan?');">
                                                        <span class="material-icons">delete</span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div> </main>
</div>
<?php include 'layout/footer.php'; ?>