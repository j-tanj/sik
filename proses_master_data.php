<?php
session_start();
include 'config/database.php';

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['id_role']) || $_SESSION['id_role'] != 1) {
    $_SESSION['master_error'] = "Anda tidak memiliki hak akses untuk melakukan tindakan ini.";
    // Coba tebak tab asal dari POST/GET, jika gagal, default ke kategori
    $tab_asal = $_POST['tab_asal'] ?? $_GET['tab_asal'] ?? 'kategori';
    header('Location: manajemen_master_data.php?tab=' . $tab_asal);
    exit;
}

// Tentukan tab tujuan untuk redirect
$tab_redirect = 'kategori'; // Default

try {
    
    // --- PROSES KATEGORI SURAT ---
    if (isset($_POST['tambah_kategori'])) {
        $tab_redirect = 'kategori';
        $nama_kategori = $_POST['nama_kategori'];
        
        if (empty($nama_kategori)) {
            $_SESSION['master_error'] = "Nama kategori tidak boleh kosong.";
        } else {
            $stmt = $db->prepare("INSERT INTO kategori_surat (nama_kategori) VALUES (?)");
            $stmt->execute([$nama_kategori]);
            $_SESSION['master_success'] = "Kategori surat baru berhasil ditambahkan.";
        }
    }

    else if (isset($_POST['edit_kategori'])) {
        $tab_redirect = 'kategori';
        $id_kategori = $_POST['id_kategori'];
        $nama_kategori = $_POST['nama_kategori'];
        
        if (empty($nama_kategori) || empty($id_kategori)) {
            $_SESSION['master_error'] = "Data tidak lengkap untuk mengedit kategori.";
        } else {
            $stmt = $db->prepare("UPDATE kategori_surat SET nama_kategori = ? WHERE id = ?");
            $stmt->execute([$nama_kategori, $id_kategori]);
            $_SESSION['master_success'] = "Kategori surat berhasil diperbarui.";
        }
    }

    else if (isset($_GET['hapus_kategori'])) {
        $tab_redirect = 'kategori';
        $id_kategori = $_GET['id_kategori'];
        
        if (empty($id_kategori)) {
            $_SESSION['master_error'] = "ID Kategori tidak ditemukan.";
        } else {
            $stmt = $db->prepare("DELETE FROM kategori_surat WHERE id = ?");
            $stmt->execute([$id_kategori]);
            $_SESSION['master_success'] = "Kategori surat berhasil dihapus.";
        }
    }

    // --- PROSES SIFAT SURAT ---
    else if (isset($_POST['tambah_sifat'])) {
        $tab_redirect = 'sifat';
        $nama_sifat = $_POST['nama_sifat'];
        
        if (empty($nama_sifat)) {
            $_SESSION['master_error'] = "Nama sifat tidak boleh kosong.";
        } else {
            $stmt = $db->prepare("INSERT INTO sifat_surat (nama_sifat) VALUES (?)");
            $stmt->execute([$nama_sifat]);
            $_SESSION['master_success'] = "Sifat surat baru berhasil ditambahkan.";
        }
    }

    else if (isset($_POST['edit_sifat'])) {
        $tab_redirect = 'sifat';
        $id_sifat = $_POST['id_sifat'];
        $nama_sifat = $_POST['nama_sifat'];
        
        if (empty($nama_sifat) || empty($id_sifat)) {
            $_SESSION['master_error'] = "Data tidak lengkap untuk mengedit sifat surat.";
        } else {
            $stmt = $db->prepare("UPDATE sifat_surat SET nama_sifat = ? WHERE id = ?");
            $stmt->execute([$nama_sifat, $id_sifat]);
            $_SESSION['master_success'] = "Sifat surat berhasil diperbarui.";
        }
    }

    else if (isset($_GET['hapus_sifat'])) {
        $tab_redirect = 'sifat';
        $id_sifat = $_GET['id_sifat'];
        
        if (empty($id_sifat)) {
            $_SESSION['master_error'] = "ID Sifat tidak ditemukan.";
        } else {
            $stmt = $db->prepare("DELETE FROM sifat_surat WHERE id = ?");
            $stmt->execute([$id_sifat]);
            $_SESSION['master_success'] = "Sifat surat berhasil dihapus.";
        }
    }

    // --- (BARU) PROSES UNIT KERJA ---
    else if (isset($_POST['tambah_unit_kerja'])) {
        $tab_redirect = 'unit_kerja';
        $nama_unit = $_POST['nama_unit'];
        
        if (empty($nama_unit)) {
            $_SESSION['master_error'] = "Nama unit kerja tidak boleh kosong.";
        } else {
            $stmt = $db->prepare("INSERT INTO unit_kerja (nama_unit) VALUES (?)");
            $stmt->execute([$nama_unit]);
            $_SESSION['master_success'] = "Unit kerja baru berhasil ditambahkan.";
        }
    }

    else if (isset($_POST['edit_unit_kerja'])) {
        $tab_redirect = 'unit_kerja';
        $id_unit = $_POST['id_unit'];
        $nama_unit = $_POST['nama_unit'];
        
        if (empty($nama_unit) || empty($id_unit)) {
            $_SESSION['master_error'] = "Data tidak lengkap untuk mengedit unit kerja.";
        } else {
            $stmt = $db->prepare("UPDATE unit_kerja SET nama_unit = ? WHERE id = ?");
            $stmt->execute([$nama_unit, $id_unit]);
            $_SESSION['master_success'] = "Unit kerja berhasil diperbarui.";
        }
    }

    else if (isset($_GET['hapus_unit_kerja'])) {
        $tab_redirect = 'unit_kerja';
        $id_unit = $_GET['id_unit'];
        
        if (empty($id_unit)) {
            $_SESSION['master_error'] = "ID Unit Kerja tidak ditemukan.";
        } else {
            $stmt = $db->prepare("DELETE FROM unit_kerja WHERE id = ?");
            $stmt->execute([$id_unit]);
            $_SESSION['master_success'] = "Unit kerja berhasil dihapus.";
        }
    }

    // --- (BARU) PROSES INSTRUKSI DISPOSISI ---
    else if (isset($_POST['tambah_instruksi'])) {
        $tab_redirect = 'instruksi';
        $isi_instruksi = $_POST['isi_instruksi'];
        
        if (empty($isi_instruksi)) {
            $_SESSION['master_error'] = "Isi instruksi tidak boleh kosong.";
        } else {
            $stmt = $db->prepare("INSERT INTO instruksi_disposisi (isi_instruksi) VALUES (?)");
            $stmt->execute([$isi_instruksi]);
            $_SESSION['master_success'] = "Instruksi baru berhasil ditambahkan.";
        }
    }

    else if (isset($_POST['edit_instruksi'])) {
        $tab_redirect = 'instruksi';
        $id_instruksi = $_POST['id_instruksi'];
        $isi_instruksi = $_POST['isi_instruksi'];
        
        if (empty($isi_instruksi) || empty($id_instruksi)) {
            $_SESSION['master_error'] = "Data tidak lengkap untuk mengedit instruksi.";
        } else {
            $stmt = $db->prepare("UPDATE instruksi_disposisi SET isi_instruksi = ? WHERE id = ?");
            $stmt->execute([$isi_instruksi, $id_instruksi]);
            $_SESSION['master_success'] = "Instruksi berhasil diperbarui.";
        }
    }

    else if (isset($_GET['hapus_instruksi'])) {
        $tab_redirect = 'instruksi';
        $id_instruksi = $_GET['id_instruksi'];
        
        if (empty($id_instruksi)) {
            $_SESSION['master_error'] = "ID Instruksi tidak ditemukan.";
        } else {
            $stmt = $db->prepare("DELETE FROM instruksi_disposisi WHERE id = ?");
            $stmt->execute([$id_instruksi]);
            $_SESSION['master_success'] = "Instruksi berhasil dihapus.";
        }
    }

    // --- (BARU) PROSES ROLE PENGGUNA ---
    else if (isset($_POST['tambah_role'])) {
        $tab_redirect = 'role';
        $nama_role = $_POST['nama_role'];
        
        if (empty($nama_role)) {
            $_SESSION['master_error'] = "Nama role tidak boleh kosong.";
        } else {
            $stmt = $db->prepare("INSERT INTO roles (nama_role) VALUES (?)");
            $stmt->execute([$nama_role]);
            $_SESSION['master_success'] = "Role baru berhasil ditambahkan.";
        }
    }

    else if (isset($_POST['edit_role'])) {
        $tab_redirect = 'role';
        $id_role = $_POST['id_role'];
        $nama_role = $_POST['nama_role'];
        
        if (empty($nama_role) || empty($id_role)) {
            $_SESSION['master_error'] = "Data tidak lengkap untuk mengedit role.";
        } else {
            $stmt = $db->prepare("UPDATE roles SET nama_role = ? WHERE id = ?");
            $stmt->execute([$nama_role, $id_role]);
            $_SESSION['master_success'] = "Role berhasil diperbarui.";
        }
    }

    else if (isset($_GET['hapus_role'])) {
        $tab_redirect = 'role';
        $id_role = $_GET['id_role'];
        
        if (empty($id_role)) {
            $_SESSION['master_error'] = "ID Role tidak ditemukan.";
        } else {
            $stmt = $db->prepare("DELETE FROM roles WHERE id = ?");
            $stmt->execute([$id_role]);
            $_SESSION['master_success'] = "Role berhasil dihapus.";
        }
    }


} catch (PDOException $e) {
    // Tangani error jika data terikat (Foreign Key constraint)
    if ($e->getCode() == '23000') {
         $_SESSION['master_error'] = "Gagal menghapus: Data ini sedang digunakan oleh data lain (Pengguna atau Surat).";
    } else {
        $_SESSION['master_error'] = "Terjadi error database: " . $e->getMessage();
    }
    
    // Tentukan tab redirect dari error
    if (isset($_POST['tambah_kategori']) || isset($_POST['edit_kategori']) || isset($_GET['hapus_kategori'])) {
        $tab_redirect = 'kategori';
    } else if (isset($_POST['tambah_sifat']) || isset($_POST['edit_sifat']) || isset($_GET['hapus_sifat'])) {
        $tab_redirect = 'sifat';
    } else if (isset($_POST['tambah_unit_kerja']) || isset($_POST['edit_unit_kerja']) || isset($_GET['hapus_unit_kerja'])) {
        $tab_redirect = 'unit_kerja';
    } else if (isset($_POST['tambah_instruksi']) || isset($_POST['edit_instruksi']) || isset($_GET['hapus_instruksi'])) {
        $tab_redirect = 'instruksi';
    } else if (isset($_POST['tambah_role']) || isset($_POST['edit_role']) || isset($_GET['hapus_role'])) {
        $tab_redirect = 'role';
    }
}

// Redirect kembali ke tab yang benar
header('Location: manajemen_master_data.php?tab=' . $tab_redirect);
exit;
?>