<?php
// Mulai session untuk menampilkan pesan error/sukses
session_start();

// Jika pengguna SUDAH login, arahkan langsung ke index.php
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Muat koneksi database (kita butuh ini untuk dropdown)
include 'config/database.php';

// Ambil data untuk dropdown
try {
    $roles = $db->query("SELECT * FROM roles ORDER BY nama_role")->fetchAll(PDO::FETCH_ASSOC);
    $unit_kerja = $db->query("SELECT * FROM unit_kerja ORDER BY nama_unit")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Jika query gagal, tampilkan error sederhana
    die("Gagal mengambil data master: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - SIKAP</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">

    <div class="login-container">
        <form action="proses_register.php" method="POST" class="login-form">
            <h2>Registrasi Akun Baru</h2>
            <p>Daftarkan akun Anda untuk SIKAP</p>
            
            <hr>

            <?php
            // Tampilkan pesan error jika ada (dari proses_register.php)
            if (isset($_SESSION['register_error'])) {
                echo '<div class="login-error">' . htmlspecialchars($_SESSION['register_error']) . '</div>';
                unset($_SESSION['register_error']); // Hapus pesan setelah ditampilkan
            }
            ?>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" required>
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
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
                <button type="submit" class="btn-login">Daftar</button>
            </div>

            <p class="login-register-link">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </p>
        </form>
    </div>

</body>
</html>