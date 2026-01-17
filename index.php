<?php
// 1. Definisikan Kunci Menu & Panggil Penjaga
$currentPage = 'dashboard';
include 'utils/auth_check.php';
check_menu_access($currentPage);

include 'config/database.php';

// --- TAHAP 37, 38, & 39: LOGIKA PENGAMBILAN DATA WIDGET ---
$user_role = $_SESSION['id_role'];
$user_unit_kerja_id = $_SESSION['id_unit_kerja'];
$fetch_error = null;

// Inisialisasi variabel data
$count_verifikasi = 0;
$count_surat_bulan_ini = 0;
$count_disposisi_baru = 0;
$feed_aktivitas = [];
$data_grafik_batang = []; // (BARU)
$data_grafik_lingkaran = []; // (BARU)

try {
    $db->query("SET time_zone = '+07:00'");
    
    // 1. (Khusus Admin) Ambil jumlah pengguna menunggu verifikasi
    if ($user_role == 1) {
        $stmt_verif = $db->query("SELECT COUNT(*) FROM users WHERE is_verified = 0");
        $count_verifikasi = $stmt_verif->fetchColumn();
    }
    
    // 2. (Semua Role) Ambil jumlah surat masuk bulan ini
    $stmt_surat = $db->prepare("SELECT COUNT(*) FROM surat_masuk WHERE MONTH(tanggal_diterima) = MONTH(NOW()) AND YEAR(tanggal_diterima) = YEAR(NOW())");
    $stmt_surat->execute();
    $count_surat_bulan_ini = $stmt_surat->fetchColumn();

    // 3. (Logika Widget Angka Disposisi per Role - sudah ada)
    if ($user_role == 3) { // Staf
        $stmt_disp = $db->prepare("SELECT COUNT(*) FROM disposisi_tujuan WHERE id_unit_tujuan = ? AND status_baca = 'Belum Dibaca'");
        $stmt_disp->execute([$user_unit_kerja_id]);
        $count_disposisi_baru = $stmt_disp->fetchColumn();
    }
    if ($user_role == 2) { // Pimpinan
        $stmt_disp_tunggu = $db->prepare("SELECT COUNT(dt.id) FROM disposisi_tujuan dt JOIN disposisi d ON dt.id_disposisi = d.id WHERE d.id_pengirim = ? AND dt.status_tindak_lanjut = 'Menunggu'");
        $stmt_disp_tunggu->execute([$_SESSION['user_id']]);
        $count_disposisi_baru = $stmt_disp_tunggu->fetchColumn();
    }

    // 4. (Logika Feed Aktivitas - sudah ada)
    if ($user_role == 3) { // Feed Staf
        $stmt_feed_staf = $db->prepare("SELECT dt.id as id_tujuan, sm.judul_surat, u_pengirim.nama_lengkap as nama_pengirim, d.tanggal_disposisi FROM disposisi_tujuan dt JOIN disposisi d ON dt.id_disposisi = d.id JOIN surat_masuk sm ON d.id_surat_masuk = sm.id JOIN users u_pengirim ON d.id_pengirim = u_pengirim.id WHERE dt.id_unit_tujuan = ? ORDER BY d.tanggal_disposisi DESC LIMIT 5");
        $stmt_feed_staf->execute([$user_unit_kerja_id]);
        $feed_aktivitas = $stmt_feed_staf->fetchAll(PDO::FETCH_ASSOC);
    }
    if ($user_role == 1 || $user_role == 2) { // Feed Admin/Pimpinan
        $stmt_feed_admin = $db->query("SELECT id, judul_surat, asal_surat, tanggal_diterima FROM surat_masuk ORDER BY tanggal_diterima DESC, created_at DESC LIMIT 5");
        $feed_aktivitas = $stmt_feed_admin->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // --- (BARU) 5. Kueri untuk Grafik (Hanya untuk Admin/Pimpinan) ---
    if ($user_role == 1 || $user_role == 2) {
        // Data Grafik Batang (Tren 7 Hari)
        $stmt_batang = $db->query(
            "SELECT 
                DATE(tanggal_diterima) as tanggal, 
                COUNT(*) as jumlah 
             FROM surat_masuk 
             WHERE tanggal_diterima >= CURDATE() - INTERVAL 6 DAY
             GROUP BY DATE(tanggal_diterima)
             ORDER BY tanggal ASC"
        );
        $data_grafik_batang = $stmt_batang->fetchAll(PDO::FETCH_ASSOC);

        // Data Grafik Lingkaran (Komposisi Sifat)
        $stmt_lingkaran = $db->query(
            "SELECT 
                s.nama_sifat, 
                COUNT(sm.id) as jumlah 
             FROM sifat_surat s
             LEFT JOIN surat_masuk sm ON s.id = sm.id_sifat
             GROUP BY s.nama_sifat
             ORDER BY jumlah DESC"
        );
        $data_grafik_lingkaran = $stmt_lingkaran->fetchAll(PDO::FETCH_ASSOC);
    }
    // --- AKHIR LOGIKA DATA WIDGET ---

} catch (PDOException $e) {
    $fetch_error = "Gagal memuat data widget: " . $e->getMessage();
}

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="main-wrapper">
    <?php include 'layout/topbar.php'; ?>
    
    <main class="content">
        
        <?php
        if (isset($_SESSION['page_error'])) {
            echo '<div class="profil-error">' . htmlspecialchars($_SESSION['page_error']) . '</div>';
            unset($_SESSION['page_error']);
        }
        if (isset($fetch_error)) {
             echo '<div class="profil-error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>
    
        <div class="content-header">
            <h2>Dashboard</h2>
        </div>

        <div class="dashboard-grid">

            <div class="dashboard-col">
                <?php if ($user_role == 1): // Admin ?>
                <div class="dashboard-widget widget-admin">
                    <div class="widget-header"><span class="material-icons">how_to_reg</span><h3>Permintaan Verifikasi Akun</h3></div>
                    <div class="widget-body">
                        <span class="widget-rekap-angka"><?php echo $count_verifikasi; ?></span>
                        <p>Pengguna baru menunggu verifikasi.</p>
                        <a href="manajemen_pengguna.php?tab=verifikasi" class="btn btn-primary btn-sm">Lihat Daftar</a>
                    </div>
                </div>
                <?php endif; ?>
                <div class="dashboard-widget">
                    <div class="widget-header"><span class="material-icons">mail_outline</span><h3>Surat Masuk Bulan Ini</h3></div>
                    <div class="widget-body">
                        <span class="widget-rekap-angka"><?php echo $count_surat_bulan_ini; ?></span>
                        <p>Total surat masuk diterima bulan ini.</p>
                    </div>
                </div>
                <?php if ($user_role == 3): // Staf ?>
                <div class="dashboard-widget widget-info">
                     <div class="widget-header"><span class="material-icons">call_received</span><h3>Disposisi Baru Diterima</h3></div>
                    <div class="widget-body">
                        <span class="widget-rekap-angka"><?php echo $count_disposisi_baru; ?></span>
                        <p>Disposisi baru menunggu untuk dibaca.</p>
                        <a href="disposisi.php" class="btn btn-primary btn-sm">Lihat Disposisi</a>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($user_role == 2): // Pimpinan ?>
                <div class="dashboard-widget widget-warning">
                     <div class="widget-header"><span class="material-icons">pending_actions</span><h3>Disposisi Menunggu</h3></div>
                    <div class="widget-body">
                        <span class="widget-rekap-angka"><?php echo $count_disposisi_baru; ?></span>
                        <p>Tugas disposisi sedang dikerjakan staf.</p>
                        <a href="disposisi.php" class="btn btn-primary btn-sm">Lihat Riwayat</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($user_role == 1 || $user_role == 2): ?>
            <div class="dashboard-col">
                <div class="dashboard-widget">
                    <div class="widget-header"><span class="material-icons">bar_chart</span><h3>Tren Surat Masuk (7 Hari Terakhir)</h3></div>
                    <div class="widget-body">
                        <canvas id="grafikBatang"></canvas>
                    </div>
                </div>
                 <div class="dashboard-widget">
                    <div class="widget-header"><span class="material-icons">pie_chart</span><h3>Komposisi Sifat Surat</h3></div>
                    <div class="widget-body" style="min-height: 250px; display: flex; align-items: center; justify-content: center;">
                        <canvas id="grafikLingkaran" style="max-height: 200px;"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="dashboard-col">
                <div class="dashboard-widget widget-tabel">
                     <div class="widget-header"><span class="material-icons">dynamic_feed</span><h3>Aktivitas Terbaru</h3></div>
                    <div class="widget-body">
                        <?php if (empty($feed_aktivitas)): ?>
                            <p style="text-align: center; color: #777; padding: 20px;">Tidak ada aktivitas terbaru.</p>
                        <?php else: ?>
                            <ul class="feed-list">
                                <?php if ($user_role == 1 || $user_role == 2): // Feed Pimpinan/Admin ?>
                                    <?php foreach ($feed_aktivitas as $item): ?>
                                    <li class="feed-item">
                                        <span class="material-icons feed-icon" style="color: #1E88E5;">mail</span>
                                        <div class="feed-content">
                                            <p>Surat Masuk Baru: <strong><?php echo htmlspecialchars($item['judul_surat']); ?></strong></p>
                                            <small>Dari: <?php echo htmlspecialchars($item['asal_surat']); ?> | Diterima: <?php echo date('d M Y', strtotime($item['tanggal_diterima'])); ?></small>
                                        </div>
                                        <a href="detail_surat_masuk.php?id=<?php echo $item['id']; ?>" class="feed-link"><span class="material-icons">chevron_right</span></a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if ($user_role == 3): // Feed Staf ?>
                                    <?php foreach ($feed_aktivitas as $item): ?>
                                    <li class="feed-item">
                                        <span class="material-icons feed-icon" style="color: #FF6F00;">assignment</span>
                                        <div class="feed-content">
                                            <p>Disposisi Baru: <strong><?php echo htmlspecialchars($item['judul_surat']); ?></strong></p>
                                            <small>Dari: <?php echo htmlspecialchars($item['nama_pengirim']); ?> | Diterima: <?php echo date('d M Y', strtotime($item['tanggal_disposisi'])); ?></small>
                                        </div>
                                        <a href="detail_disposisi.php?id=<?php echo $item['id_tujuan']; ?>" class="feed-link"><span class="material-icons">chevron_right</span></a>
                                    </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        </div> </main>

</div> <?php if ($user_role == 1 || $user_role == 2): // Hanya muat skrip jika Pimpinan/Admin ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- 1. DATA UNTUK GRAFIK BATANG (TREN 7 HARI) ---
    <?php
        // Siapkan data 7 hari terakhir
        $labels_batang = [];
        $data_surat = [];
        $tanggal_sekarang = new DateTime();
        $map_data = [];
        
        // Ubah hasil query ke format map agar mudah diakses
        foreach ($data_grafik_batang as $item) {
            $map_data[$item['tanggal']] = $item['jumlah'];
        }
        
        for ($i = 6; $i >= 0; $i--) {
            // Salin tanggal agar tidak berubah
            $tanggal = (clone $tanggal_sekarang)->modify("-$i days");
            $format_label = $tanggal->format('d M'); // Label (misal: 31 Okt)
            $format_index = $tanggal->format('Y-m-d'); // Index (misal: 2025-10-31)
            
            $labels_batang[] = $format_label;
            $data_surat[] = $map_data[$format_index] ?? 0; // Jika tgl tsb tidak ada di query, beri nilai 0
        }
    ?>
    
    var ctxBatang = document.getElementById('grafikBatang');
    if (ctxBatang) {
        new Chart(ctxBatang, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels_batang); ?>,
                datasets: [{
                    label: 'Surat Masuk',
                    data: <?php echo json_encode($data_surat); ?>,
                    backgroundColor: 'rgba(30, 79, 127, 0.7)', // Warna Biru SIKAP (transparan)
                    borderColor: 'rgba(30, 79, 127, 1)',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1 // Pastikan kelipatan 1 (1, 2, 3... bukan 1.5)
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false // Sembunyikan legenda
                    }
                }
            }
        });
    }

    // --- 2. DATA UNTUK GRAFIK LINGKARAN (KOMPOSISI SIFAT) ---
    <?php
        $labels_lingkaran = [];
        $data_sifat = [];
        foreach ($data_grafik_lingkaran as $item) {
            $labels_lingkaran[] = $item['nama_sifat'];
            $data_sifat[] = (int)$item['jumlah'];
        }
        // Jika tidak ada data sama sekali, tambahkan data "Kosong" agar grafik tidak error
        if (empty($labels_lingkaran) || array_sum($data_sifat) == 0) {
            $labels_lingkaran = ['Belum Ada Data'];
            $data_sifat = [1];
        }
    ?>
    
    var ctxLingkaran = document.getElementById('grafikLingkaran');
    if (ctxLingkaran) {
        new Chart(ctxLingkaran, {
            type: 'doughnut', // Tipe donat (lingkaran tengah bolong)
            data: {
                labels: <?php echo json_encode($labels_lingkaran); ?>,
                datasets: [{
                    label: 'Jumlah Surat',
                    data: <?php echo json_encode($data_sifat); ?>,
                    backgroundColor: [
                        'rgba(30, 79, 127, 0.8)', // Biru SIKAP
                        'rgba(255, 111, 0, 0.8)',  // Oranye (Disposisi)
                        'rgba(15, 81, 50, 0.8)',   // Hijau (Selesai)
                        'rgba(211, 47, 47, 0.8)',  // Merah (Error)
                        'rgba(173, 181, 189, 0.8)' // Abu-abu
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right', // Pindahkan legenda ke kanan
                    }
                }
            }
        });
    }

});
</script>
<?php endif; // Akhir skrip khusus Admin/Pimpinan ?>

<?php include 'layout/footer.php'; ?>