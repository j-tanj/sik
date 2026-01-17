<?php
// Halaman statis untuk Lupa Password
// (Sengaja tidak memuat session atau auth_check)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - SIKAP</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">

    <div class="login-container">
        <div class="login-form"> 
            <h2 style="color: var(--warna-biru);">Lupa Password</h2>
            <p>Reset Password Manual</p>
            <hr>
            
            <div class="lupa-password-info">
                <p>Sesuai dengan kebijakan keamanan sistem, fitur reset password otomatis tidak diaktifkan.</p>
                
                <p>Untuk me-reset password akun Anda, silakan hubungi Administrator Sistem (Admin) secara langsung melalui kontak di bawah ini:</p>
                
                <strong>Email Administrator:</strong>
                <a href="mailto:admin@sikap.id">pjt@sikap.id</a>
                
                <strong>Kontak Administrator:</strong>
                <span>0812-1136-6602 (Admin SIKAP)</span>
            </div>
            
            <a href="login.php" class="btn-kembali">
                <span class="material-icons">arrow_back</span>
                Kembali ke Halaman Login
            </a>
        </div>
    </div>

</body>
</html>