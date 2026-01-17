<?php
// Mulai session untuk mengecek status login atau pesan error/sukses
session_start();

// Jika pengguna SUDAH login, arahkan langsung ke index.php
if (isset($_SESSION['user_id'])) {
    // Cek juga verifikasi di sini
    if (isset($_SESSION['is_verified']) && $_SESSION['is_verified'] == 1) {
        header('Location: index.php');
    } else {
        header('Location: profil.php');
    }
    exit;
}

// Muat koneksi database (hanya untuk file ini)
include 'config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIKAP</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">

    <div class="login-container">
        <form action="proses_login.php" method="POST" class="login-form">
            <h2>SIKAP</h2>
            <p>Sistem Informasi Kearsipan Pendamping</p>
            
            <hr>

            <?php
            // Tampilkan pesan error jika ada (dari proses_login.php)
            if (isset($_SESSION['login_error'])) {
                echo '<div class="login-error">' . htmlspecialchars($_SESSION['login_error']) . '</div>';
                unset($_SESSION['login_error']); // Hapus pesan error setelah ditampilkan
            }
            
            // Tampilkan pesan SUKSES registrasi jika ada
            if (isset($_SESSION['register_success'])) {
                echo '<div class="login-success">' . htmlspecialchars($_SESSION['register_success']) . '</div>';
                unset($_SESSION['register_success']); // Hapus pesan sukses setelah ditampilkan
            }
            ?>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group-extra">
                <a href="lupa_password.php" class="forgot-password-link">Lupa Password?</a>
            </div>
            <div class="form-group">
                <button type="submit" class="btn-login">Login</button>
            </div>

            <p class="login-register-link">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </p>
        </form>
    </div>

</body>
</html>