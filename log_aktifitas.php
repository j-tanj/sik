<?php
$currentPage = 'log_aktifitas';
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

// --- LOGIKA PENGAMBILAN DATA LOG ---
$daftar_log = [];
try {
    // Ambil log terbaru, gabungkan dengan nama pengguna
    $stmt = $db->query(
        "SELECT l.*, u.username 
         FROM log_aktifitas l
         JOIN users u ON l.id_user = u.id
         ORDER BY l.tanggal_log DESC
         LIMIT 100" // Batasi 100 log terbaru untuk performa
    );
    $daftar_log = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data log: " . $e->getMessage();
}

// Muat Header & Sidebar
include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        <div class="content-header">
            <h2>Log Aktifitas Sistem</h2>
        </div>

        <?php
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>
        
        <div class="card">
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 180px;">Tanggal</th>
                            <th style="width: 150px;">Pengguna</th>
                            <th style="width: 180px;">Aksi</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_log)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">Belum ada aktifitas yang tercatat.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_log as $log): ?>
                                <tr>
                                    <td><?php echo date('d M Y, H:i:s', strtotime($log['tanggal_log'])); ?></td>
                                    <td><?php echo htmlspecialchars($log['username']); ?></td>
                                    <td><span class="status-badge status-log"><?php echo htmlspecialchars($log['aksi']); ?></span></td>
                                    <td><?php echo htmlspecialchars($log['deskripsi']); ?></td>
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
.status-badge.status-log {
    background-color: #ECEFF1; /* Abu-abu */
    color: #37474F;
    font-weight: 600;
}
</style>

<?php include 'layout/footer.php'; ?>