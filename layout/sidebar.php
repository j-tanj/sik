<?php
// Pastikan session sudah dimulai (oleh file penjaga atau file utama)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Ambil daftar menu yang diizinkan dari session
$menu_akses = $_SESSION['menu_akses'] ?? [];
?>
<aside class="sidebar">
    <div class="sidebar-header">
        
        <button type="button" class="sidebar-close-btn" id="sidebar-close-btn">
            <span class="material-icons">close</span>
        </button>
        
        <img src="assets/img/logo_sikap.png" alt="Logo SIKAP" class="sidebar-logo">
        
        <h2>SIKAP</h2>
    </div>
    <nav class="sidebar-menu">
        <ul>
            <?php if (in_array('dashboard', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
                <a href="index.php"><span class="material-icons">dashboard</span> Dashboard</a>
            </li>
            <?php endif; ?>

            <?php if (in_array('surat_masuk', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'surat_masuk') ? 'active' : ''; ?>">
                <a href="surat_masuk.php"><span class="material-icons">mail</span> Surat Masuk</a>
            </li>
            <?php endif; ?>

            <?php if (in_array('surat_keluar', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'surat_keluar') ? 'active' : ''; ?>">
                <a href="surat_keluar.php"><span class="material-icons">send</span> Surat Keluar</a>
            </li>
            <?php endif; ?>
            
            <?php if (in_array('arsip_surat', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'arsip_surat') ? 'active' : ''; ?>">
                <a href="arsip_surat.php"><span class="material-icons">inventory</span> Arsip Surat</a>
            </li>
            <?php endif; ?>

            <?php if (in_array('disposisi', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'disposisi') ? 'active' : ''; ?>">
                <a href="disposisi.php"><span class="material-icons">assignment</span> Disposisi</a>
            </li>
            <?php endif; ?>

            <?php 
            $punya_akses_admin = false;
            if ( in_array('manajemen_pengguna', $menu_akses) ||
                 in_array('role_management', $menu_akses) ||
                 in_array('manajemen_master_data', $menu_akses) ||
                 in_array('laporan', $menu_akses) ||
                 in_array('log_aktifitas', $menu_akses) ) {
                $punya_akses_admin = true;
            }
            ?>
            
            <?php if ($punya_akses_admin): ?>
                <li class="menu-section-title">Manajemen Sistem</li>
                
                <?php if (in_array('manajemen_pengguna', $menu_akses)): ?>
                <li class="menu-item <?php echo ($currentPage == 'manajemen_pengguna') ? 'active' : ''; ?>">
                    <a href="manajemen_pengguna.php"><span class="material-icons">manage_accounts</span> Manajemen Pengguna</a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('role_management', $menu_akses)): ?>
                <li class="menu-item <?php echo ($currentPage == 'role_management') ? 'active' : ''; ?>">
                    <a href="role_management.php"><span class="material-icons">admin_panel_settings</span> Role Management</a>
                </li>
                <?php endif; ?>

                <?php if (in_array('manajemen_master_data', $menu_akses)): ?>
                <li class="menu-item <?php echo ($currentPage == 'manajemen_master_data') ? 'active' : ''; ?>">
                    <a href="manajemen_master_data.php"><span class="material-icons">table_view</span> Manajemen Master Data</a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('laporan', $menu_akses)): ?>
                <li class="menu-item <?php echo ($currentPage == 'laporan') ? 'active' : ''; ?>">
                    <a href="laporan.php"><span class="material-icons">analytics</span> Laporan</a>
                </li>
                <?php endif; ?>

                <?php if (in_array('log_aktifitas', $menu_akses)): ?>
                <li class="menu-item <?php echo ($currentPage == 'log_aktifitas') ? 'active' : ''; ?>">
                    <a href="log_aktifitas.php"><span class="material-icons">history</span> Log Aktifitas</a>
                </li>
                <?php endif; ?>
            <?php endif; ?>
            <li class="menu-item-separator"></li>
            
            <?php if (in_array('profil', $menu_akses)): ?>
            <li class="menu-item <?php echo ($currentPage == 'profil') ? 'active' : ''; ?>">
                <a href="profil.php"><span class="material-icons">account_circle</span> Profil Saya</a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>