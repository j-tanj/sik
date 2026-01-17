<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'profil';
include 'utils/auth_check.php';
check_menu_access($currentPage); // 'profil' adalah satu-satunya halaman yg lolos cek verifikasi

// (Sisa file tetap sama)
include 'config/database.php';
$user_id = $_SESSION['user_id'];
try {
    $stmt = $db->prepare("SELECT nama_lengkap, username, email, no_telp, foto_profil FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header('Location: logout.php');
        exit;
    }
} catch (PDOException $e) {
    die("Gagal mengambil data pengguna: " . $e->getMessage());
}
include 'layout/header.php';
if (isset($_SESSION['is_verified']) && $_SESSION['is_verified'] == 1) {
    include 'layout/sidebar.php';
} else {
    include 'layout/sidebar_profil.php';
}
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>

    <main class="content">
        <?php
        if (!isset($_SESSION['is_verified']) || $_SESSION['is_verified'] == 0) {
            echo '<div class="profil-notification"><strong>Akun Anda belum diverifikasi.</strong> Harap lengkapi profil Anda dan tunggu verifikasi dari Admin.</div>';
        }
        if (isset($_SESSION['profil_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['profil_error']) . '</div>';
            unset($_SESSION['profil_error']);
        }
        if (isset($_SESSION['profil_success'])) {
            echo '<div class="profil-success">' . htmlspecialchars($_SESSION['profil_success']) . '</div>';
            unset($_SESSION['profil_success']);
        }
        ?>
        <h2>Profil Pengguna</h2>
        <p>Kelola informasi akun dan kata sandi Anda di sini.</p>
        <div class="card-container">
            <div class="card card-profil">
                <h3 class="card-header">Informasi Dasar</h3>
                <form action="proses_update_profil.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Foto Profil</label>
                        <div class="profil-pic-container">
                            <img src="assets/img/profil/<?php echo htmlspecialchars($user['foto_profil'] ?? 'default.png'); ?>" alt="Foto Profil" id="profil-pic-preview">
                            <input type="file" name="foto_profil" id="foto_profil" accept="image/png, image/jpeg">
                            <label for="foto_profil" class="btn-upload">Ganti Foto</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly disabled>
                        <small>Username tidak dapat diubah.</small>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="no_telp">No. Telepon</label>
                        <input type="text" id="no_telp" name="no_telp" value="<?php echo htmlspecialchars($user['no_telp'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <button type="submit" name="update_info" class="btn-profil-save">Simpan Perubahan Info</button>
                    </div>
                </form>
            </div>
            <div class="card card-profil">
                <h3 class="card-header">Ganti Kata Sandi</h3>
                <form action="proses_update_profil.php" method="POST">
                    <div class="form-group">
                        <label for="password_lama">Kata Sandi Saat Ini</label>
                        <input type="password" id="password_lama" name="password_lama" required>
                    </div>
                    <div class="form-group">
                        <label for="password_baru">Kata Sandi Baru</label>
                        <input type="password" id="password_baru" name="password_baru" required>
                    </div>
                    <div class="form-group">
                        <label for="konfirmasi_password">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" name="update_password" class="btn-profil-save">Ganti Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
document.getElementById('foto_profil').onchange = function (evt) {
    var reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('profil-pic-preview').src = e.target.result;
    };
    if (evt.target.files.length > 0) {
        reader.readAsDataURL(evt.target.files[0]);
    }
};
</script>
<?php include 'layout/footer.php'; ?>