<?php
$currentPage = 'surat_keluar';
include 'utils/auth_check.php';
check_menu_access($currentPage);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: profil.php');
    exit;
}

include 'config/database.php';
include 'layout/header.php';
include 'layout/sidebar.php';

// --- LOGIKA PENGAMBILAN DATA SURAT KELUAR ---
$daftar_surat_keluar = [];
try {
    $stmt = $db->query(
        "SELECT sk.*, u.nama_lengkap as nama_pembuat 
         FROM surat_keluar sk
         LEFT JOIN users u ON sk.id_pembuat = u.id
         ORDER BY sk.tanggal_kirim DESC, sk.created_at DESC"
    );
    $daftar_surat_keluar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $fetch_error = "Gagal mengambil data surat keluar: " . $e->getMessage();
}

// Cek Role (untuk hak akses Edit/Hapus)
$user_role = $_SESSION['id_role'];
$user_id = $_SESSION['user_id'];
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <div class="content-header">
            <h2>Manajemen Surat Keluar</h2>
            <?php if ($user_role == 1 || $user_role == 3): // Hanya Admin & Staf yang boleh menambah ?>
                <a href="surat_keluar_tambah.php" class="btn btn-primary">
                    <span class="material-icons">add</span>
                    Buat Surat Keluar Baru
                </a>
            <?php endif; ?>
        </div>

        <?php
        if (isset($_SESSION['surat_keluar_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['surat_keluar_success']) . '</div>';
            unset($_SESSION['surat_keluar_success']);
        }
        if (isset($_SESSION['surat_keluar_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['surat_keluar_error']) . '</div>';
            unset($_SESSION['surat_keluar_error']);
        }
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>

        <div class="card">
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nomor Surat</th>
                            <th>Judul Surat</th>
                            <th>Tujuan</th>
                            <th>Tanggal Kirim</th>
                            <th>Pembuat</th>
                            <th style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_surat_keluar)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">Belum ada data surat keluar.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_surat_keluar as $surat): 
                                $file_path = 'uploads/surat_keluar/' . htmlspecialchars($surat['file_surat']);
                                
                                // Cek hak akses untuk Edit/Hapus
                                // Admin (1) bisa semua, Staf (3) hanya milik sendiri
                                $can_manage = ($user_role == 1 || ($user_role == 3 && $surat['id_pembuat'] == $user_id));
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($surat['nomor_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['judul_surat']); ?></td>
                                    <td><?php echo htmlspecialchars($surat['tujuan_surat']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($surat['tanggal_kirim'])); ?></td>
                                    <td><?php echo htmlspecialchars($surat['nama_pembuat']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="detail_surat_keluar.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-view" title="Lihat Detail">
                                                <span class="material-icons">visibility</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" target="_blank" class="btn-icon btn-preview" title="Preview File">
                                                <span class="material-icons">find_in_page</span>
                                            </a>
                                            <a href="<?php echo $file_path; ?>" class="btn-icon btn-download" title="Download File" download>
                                                <span class="material-icons">download</span>
                                            </a>
                                            
                                            <?php if ($can_manage): ?>
                                                <a href="edit_surat_keluar.php?id=<?php echo $surat['id']; ?>" class="btn-icon btn-edit" title="Edit Surat">
                                                    <span class="material-icons">edit</span>
                                                </a>
                                                <a href="proses_surat_keluar.php?hapus_surat_keluar=1&id=<?php echo $surat['id']; ?>" class="btn-icon btn-delete" title="Hapus Surat" onclick="return confirm('Apakah Anda yakin ingin menghapus surat keluar ini beserta filenya?');">
                                                    <span class="material-icons">delete</span>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn-icon" disabled><span class="material-icons">edit_off</span></button>
                                                <button class="btn-icon" disabled><span class="material-icons">delete_outline</span></button>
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
    </main>
</div>

<?php
include 'layout/footer.php';
?>