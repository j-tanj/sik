<?php
// Halaman publik, tidak perlu login atau auth_check.
// Kita hanya perlu koneksi DB.
include 'config/database.php';

$token = $_GET['token'] ?? null;
$error_message = null;
$surat = null;
$lampiran_disposisi = [];

if (empty($token) || !isset($db)) {
    $error_message = "Token tidak valid atau koneksi database gagal.";
} else {
    try {
        // Set zona waktu agar kadaluwarsa akurat
        $db->query("SET time_zone = '+07:00'");
        
        // 1. Validasi Token
        // Cek apakah token ada DAN tanggal_kadaluwarsa > SEKARANG()
        $stmt_token = $db->prepare(
            "SELECT * FROM shared_links 
             WHERE token = ? AND tanggal_kadaluwarsa > NOW()"
        );
        $stmt_token->execute([$token]);
        $link_data = $stmt_token->fetch(PDO::FETCH_ASSOC);

        if (!$link_data) {
            // Token tidak ditemukan atau sudah kadaluwarsa
            throw new Exception("Link tidak valid atau telah kadaluwarsa.");
        }

        // 2. Ambil Data Surat (Tergantung Tipe)
        if (!empty($link_data['id_surat_masuk'])) {
            // --- INI SURAT MASUK ---
            $stmt_surat = $db->prepare(
                "SELECT judul_surat, nomor_surat, file_surat 
                 FROM surat_masuk WHERE id = ?"
            );
            $stmt_surat->execute([$link_data['id_surat_masuk']]);
            $surat = $stmt_surat->fetch(PDO::FETCH_ASSOC);
            $surat['file_path'] = 'uploads/surat_masuk/' . $surat['file_surat'];
            
            // Sesuai rancangan: "Jika surat sudah didisposisi, link akan otomatis menyertakan lampiran disposisi."
            $stmt_disp = $db->prepare(
                "SELECT file_lampiran_disposisi 
                 FROM disposisi 
                 WHERE id_surat_masuk = ? AND file_lampiran_disposisi IS NOT NULL"
            );
            $stmt_disp->execute([$link_data['id_surat_masuk']]);
            $lampiran_disposisi = $stmt_disp->fetchAll(PDO::FETCH_COLUMN);

        } else if (!empty($link_data['id_surat_keluar'])) {
            // --- INI SURAT KELUAR ---
            $stmt_surat = $db->prepare(
                "SELECT judul_surat, nomor_surat, file_surat 
                 FROM surat_keluar WHERE id = ?"
            );
            $stmt_surat->execute([$link_data['id_surat_keluar']]);
            $surat = $stmt_surat->fetch(PDO::FETCH_ASSOC);
            $surat['file_path'] = 'uploads/surat_keluar/' . $surat['file_surat'];
        } else {
            throw new Exception("Data surat tidak ditemukan untuk token ini.");
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Dokumen - SIKAP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            --warna-biru: #1E4F7F;
            --warna-putih: #F8FBFB;
            --warna-border: #E0E0E0;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--warna-putih);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 20px auto;
            background-color: #fff;
            border: 1px solid var(--warna-border);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .header-public {
            padding: 20px;
            border-bottom: 1px solid var(--warna-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-public h2 {
            color: var(--warna-biru);
            margin: 0;
        }
        .body-public {
            padding: 20px;
        }
        .error-box {
            background-color: #FFEBEE;
            color: #D32F2F;
            border: 1px solid #FFCDD2;
            padding: 20px;
            border-radius: 4px;
            text-align: center;
            font-weight: 500;
        }
        .file-viewer-public {
            min-height: 700px;
            border: none;
            width: 100%;
        }
        .download-section {
            padding-top: 20px;
            margin-top: 20px;
            border-top: 1px dashed var(--warna-border);
        }
        .download-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .download-item span {
            font-weight: 500;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            background-color: var(--warna-biru);
            color: #fff;
        }
        .btn .material-icons {
            font-size: 18px;
            margin-right: 8px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-public">
            <h2>SIKAP - Lihat Dokumen Cepat</h2>
            <span class="material-icons" style="color: var(--warna-biru); font-size: 32px;">verified_user</span>
        </div>
        
        <div class="body-public">
            <?php if ($error_message): ?>
                
                <div class="error-box">
                    <span class="material-icons" style="font-size: 48px; margin-bottom: 10px;">error_outline</span>
                    <h3>Akses Ditolak</h3>
                    <p><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            
            <?php elseif ($surat): ?>
            
                <h3><?php echo htmlspecialchars($surat['judul_surat']); ?></h3>
                <p>Nomor Surat: <strong><?php echo htmlspecialchars($surat['nomor_surat']); ?></strong></p>

                <iframe src="<?php echo htmlspecialchars($surat['file_path']); ?>" class="file-viewer-public"></iframe>

                <div class="download-section">
                    <strong>File Terlampir:</strong>
                    
                    <div class="download-item">
                        <span>Surat Utama (<?php echo htmlspecialchars($surat['file_surat']); ?>)</span>
                        <a href="<?php echo htmlspecialchars($surat['file_path']); ?>" class="btn" download>
                            <span class="material-icons">download</span> Download
                        </a>
                    </div>
                    
                    <?php foreach ($lampiran_disposisi as $index => $file_lampiran): ?>
                        <div class="download-item">
                            <span>Lampiran Disposisi #<?php echo $index + 1; ?></span>
                            <a href="uploads/disposisi/<?php echo htmlspecialchars($file_lampiran); ?>" class="btn" download>
                                <span class="material-icons">download</span> Download
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                 <div class="error-box">
                    <p>Terjadi kesalahan tidak diketahui.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>