<?php
session_start();
include 'config/database.php';

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}
// (Sesuai rancangan, Staf Bidang (3) dan Admin (1) boleh mengelola ini)
if ($_SESSION['id_role'] != 1 && $_SESSION['id_role'] != 3) {
     $_SESSION['surat_keluar_error'] = "Anda tidak memiliki hak akses untuk mengelola surat keluar.";
     header('Location: surat_keluar.php');
     exit;
}

$upload_dir = 'uploads/surat_keluar/'; // Folder upload
$upload_file_path = null;
$redirect_page = 'surat_keluar.php'; // Default kembali ke daftar

try {
    // --- AKSI 1: TAMBAH SURAT KELUAR ---
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah_surat_keluar') {
        $redirect_page = 'surat_keluar_tambah.php'; // Kembali ke form jika error
        
        $judul_surat = $_POST['judul_surat'];
        $nomor_surat = $_POST['nomor_surat'];
        $tujuan_surat = $_POST['tujuan_surat'];
        $tanggal_kirim = $_POST['tanggal_kirim'];
        $id_kategori = $_POST['id_kategori'];
        $id_sifat = $_POST['id_sifat'];
        $catatan = $_POST['catatan'] ?: null;
        $id_pembuat = $_SESSION['user_id'];
        $file_surat_info = $_FILES['file_surat'];

        // Validasi
        if (empty($judul_surat) || empty($nomor_surat) || empty($tujuan_surat) || empty($tanggal_kirim) || empty($id_kategori) || empty($id_sifat)) {
            throw new Exception("Semua field wajib diisi (kecuali catatan).");
        }
        if ($file_surat_info['error'] !== UPLOAD_ERR_OK) {
             throw new Exception("Tidak ada file yang diupload atau terjadi error upload.");
        }

        // --- Proses Upload File (Hanya PDF Sesuai Rancangan) ---
        $file_ext = strtolower(pathinfo($file_surat_info['name'], PATHINFO_EXTENSION));
        if ($file_ext != 'pdf') {
            throw new Exception("Hanya file format PDF yang diizinkan untuk Surat Keluar.");
        }
        
        $original_name_without_ext = pathinfo($file_surat_info['name'], PATHINFO_FILENAME);
        $safe_original_name = preg_replace("/[^a-zA-Z0-9_-]/", "_", $original_name_without_ext);
        $file_surat_name = $id_pembuat . '_SK_' . time() . '_' . $safe_original_name . '.' . $file_ext;
        $upload_file_path = $upload_dir . $file_surat_name;
        
        if ($file_surat_info['size'] > 20971520) { // Batas 20MB
             throw new Exception("Ukuran file melebihi batas 20MB.");
        }
        if (!move_uploaded_file($file_surat_info['tmp_name'], $upload_file_path)) {
            throw new Exception("Gagal memindahkan file upload.");
        }

        // Simpan ke Database
        $stmt_insert = $db->prepare(
            "INSERT INTO surat_keluar (judul_surat, nomor_surat, tujuan_surat, tanggal_kirim, id_kategori, id_sifat, catatan, file_surat, id_pembuat) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt_insert->execute([
            $judul_surat, $nomor_surat, $tujuan_surat, $tanggal_kirim, $id_kategori, $id_sifat, $catatan, $file_surat_name, $id_pembuat
        ]);
        
        $_SESSION['surat_keluar_success'] = "Surat keluar baru berhasil disimpan.";
        $redirect_page = 'surat_keluar.php'; // Ke daftar setelah sukses

    }
    // --- AKSI 2: EDIT SURAT KELUAR ---
    else if (isset($_POST['aksi']) && $_POST['aksi'] == 'edit_surat_keluar') {
        $id_surat = $_POST['id_surat'];
        $redirect_page = 'edit_surat_keluar.php?id=' . $id_surat; // Kembali ke form edit jika error

        $judul_surat = $_POST['judul_surat'];
        $nomor_surat = $_POST['nomor_surat'];
        $tujuan_surat = $_POST['tujuan_surat'];
        $tanggal_kirim = $_POST['tanggal_kirim'];
        $id_kategori = $_POST['id_kategori'];
        $id_sifat = $_POST['id_sifat'];
        $catatan = $_POST['catatan'] ?: null;
        $file_lama = $_POST['file_lama'];
        $file_surat_info = $_FILES['file_surat'];

        if (empty($id_surat) || empty($judul_surat) || empty($nomor_surat) || empty($tujuan_surat) || empty($tanggal_kirim) || empty($id_kategori) || empty($id_sifat)) {
            throw new Exception("Semua field wajib diisi (kecuali catatan).");
        }

        $file_surat_name = $file_lama; // Default gunakan file lama

        // Cek jika ada file BARU diupload
        if (isset($file_surat_info) && $file_surat_info['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($file_surat_info['name'], PATHINFO_EXTENSION));
            if ($file_ext != 'pdf') { throw new Exception("Format file baru harus PDF."); }
            
            $original_name_without_ext = pathinfo($file_surat_info['name'], PATHINFO_FILENAME);
            $safe_original_name = preg_replace("/[^a-zA-Z0-9_-]/", "_", $original_name_without_ext);
            $file_surat_name = $_SESSION['user_id'] . '_SK_' . time() . '_' . $safe_original_name . '.' . $file_ext;
            $upload_file_path = $upload_dir . $file_surat_name;
            
            if ($file_surat_info['size'] > 20971520) { throw new Exception("Ukuran file baru melebihi 20MB."); }
            
            if (move_uploaded_file($file_surat_info['tmp_name'], $upload_file_path)) {
                // Hapus file LAMA
                $file_lama_path = $upload_dir . $file_lama;
                if (!empty($file_lama) && file_exists($file_lama_path)) {
                    unlink($file_lama_path);
                }
            } else {
                throw new Exception("Gagal memindahkan file upload baru.");
            }
        } // Akhir 'jika ada file baru'

        // Update Database
        $stmt_update = $db->prepare(
            "UPDATE surat_keluar SET 
             judul_surat = ?, nomor_surat = ?, tujuan_surat = ?, tanggal_kirim = ?, 
             id_kategori = ?, id_sifat = ?, catatan = ?, file_surat = ?
             WHERE id = ?"
        );
        $stmt_update->execute([
            $judul_surat, $nomor_surat, $tujuan_surat, $tanggal_kirim, 
            $id_kategori, $id_sifat, $catatan, $file_surat_name, $id_surat
        ]);
        
        $_SESSION['surat_keluar_success'] = "Data surat keluar berhasil diperbarui.";
        $redirect_page = 'surat_keluar.php'; // Ke daftar setelah sukses
    }
    
    // --- AKSI 3: HAPUS SURAT KELUAR ---
    else if (isset($_GET['hapus_surat_keluar'])) {
        $id_surat_hapus = $_GET['id'];
        $redirect_page = 'surat_keluar.php';

        if (empty($id_surat_hapus)) { throw new Exception("ID Surat tidak ditemukan."); }

        // Ambil nama file
        $stmt_get_file = $db->prepare("SELECT file_surat FROM surat_keluar WHERE id = ?");
        $stmt_get_file->execute([$id_surat_hapus]);
        $file_to_delete = $stmt_get_file->fetchColumn();

        // Hapus record dari database
        $stmt_delete = $db->prepare("DELETE FROM surat_keluar WHERE id = ?");
        $stmt_delete->execute([$id_surat_hapus]);

        // Hapus file
        if ($stmt_delete->rowCount() > 0 && !empty($file_to_delete)) {
            $file_path_to_delete = $upload_dir . $file_to_delete;
            if (file_exists($file_path_to_delete)) {
                unlink($file_path_to_delete);
            }
        }
        
        $_SESSION['surat_keluar_success'] = "Surat keluar berhasil dihapus.";
    }
    else {
        throw new Exception("Aksi tidak dikenali.");
    }

} catch (Exception $e) {
    $_SESSION['surat_keluar_error'] = $e->getMessage();
    
    if (!empty($upload_file_path) && file_exists($upload_file_path)) {
        unlink($upload_file_path);
    }
}

// Redirect ke halaman yang sesuai
header('Location: ' . $redirect_page);
exit;
?>