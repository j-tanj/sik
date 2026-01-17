<?php
session_start();
include 'config/database.php';

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}
// (Nanti tambahkan cek role spesifik untuk edit/hapus)

// Tentukan halaman redirect default
$redirect_page = 'surat_masuk.php'; // Default kembali ke daftar
$upload_dir = 'uploads/surat_masuk/'; // Definisikan di awal
$upload_file_path = null; // Inisialisasi

try {
    // --- PROSES TAMBAH SURAT MASUK ---
    if (isset($_POST['aksi']) && $_POST['aksi'] == 'tambah_surat') {
        $redirect_page = 'surat_masuk_tambah.php'; // Kembali ke form jika error
        
        $judul_surat = $_POST['judul_surat'];
        $nomor_surat = $_POST['nomor_surat'];
        $asal_surat = $_POST['asal_surat'];
        $tanggal_surat = $_POST['tanggal_surat'];
        $tanggal_diterima = $_POST['tanggal_diterima'];
        $id_kategori = $_POST['id_kategori'];
        $id_sifat = $_POST['id_sifat'];
        $id_penerima = $_SESSION['user_id'];
        $file_surat_info = $_FILES['file_surat']; // Ambil info file

        // Validasi dasar
        if (empty($judul_surat) || empty($nomor_surat) || empty($asal_surat) || empty($tanggal_surat) || empty($tanggal_diterima) || empty($id_kategori) || empty($id_sifat)) {
            throw new Exception("Semua field wajib diisi.");
        }
        if ($file_surat_info['error'] !== UPLOAD_ERR_OK) {
             $upload_errors = [
                UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi batas server (upload_max_filesize).",
                UPLOAD_ERR_FORM_SIZE  => "Ukuran file melebihi batas form (MAX_FILE_SIZE).",
                UPLOAD_ERR_PARTIAL    => "File hanya terupload sebagian.",
                UPLOAD_ERR_NO_FILE    => "Tidak ada file yang diupload.",
                UPLOAD_ERR_NO_TMP_DIR => "Folder temporary server tidak ditemukan.",
                UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk.",
                UPLOAD_ERR_EXTENSION  => "Ekstensi PHP menghentikan upload file.",
             ];
             throw new Exception($upload_errors[$file_surat_info['error']] ?? "Terjadi error tidak dikenal saat upload.");
        }

        // Proses Upload File Baru
        $file_ext = strtolower(pathinfo($file_surat_info['name'], PATHINFO_EXTENSION));
        $original_name_without_ext = pathinfo($file_surat_info['name'], PATHINFO_FILENAME);
        $safe_original_name = preg_replace("/[^a-zA-Z0-9_-]/", "_", $original_name_without_ext);
        $file_surat_name = $id_penerima . '_' . time() . '_' . $safe_original_name . '.' . $file_ext;
        $upload_file_path = $upload_dir . $file_surat_name; // Tetapkan path untuk error handling

        $allowed_types = ['pdf', 'doc', 'docx'];
        if (!in_array($file_ext, $allowed_types)) { throw new Exception("Format file tidak diizinkan."); }
        $max_file_size = 5 * 1024 * 1024;
        if ($file_surat_info['size'] > $max_file_size) { throw new Exception("Ukuran file melebihi 5MB."); }
        if (!move_uploaded_file($file_surat_info['tmp_name'], $upload_file_path)) { throw new Exception("Gagal memindahkan file upload."); }

        // Simpan ke Database
        $stmt_insert = $db->prepare(
            "INSERT INTO surat_masuk (judul_surat, nomor_surat, asal_surat, tanggal_surat, tanggal_diterima, id_kategori, id_sifat, file_surat, id_penerima, status) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Diterima')"
        );
        $stmt_insert->execute([
            $judul_surat, $nomor_surat, $asal_surat, $tanggal_surat, $tanggal_diterima, $id_kategori, $id_sifat, $file_surat_name, $id_penerima
        ]);
        
        $_SESSION['surat_success'] = "Surat masuk baru berhasil ditambahkan.";
        $redirect_page = 'surat_masuk.php'; // Ke daftar setelah sukses

    }
    // --- PROSES EDIT SURAT MASUK ---
    else if (isset($_POST['aksi']) && $_POST['aksi'] == 'edit_surat') {
        $id_surat = $_POST['id_surat'];
        $redirect_page = 'edit_surat_masuk.php?id=' . $id_surat; // Kembali ke form edit jika error

        $judul_surat = $_POST['judul_surat'];
        $nomor_surat = $_POST['nomor_surat'];
        $asal_surat = $_POST['asal_surat'];
        $tanggal_surat = $_POST['tanggal_surat'];
        $tanggal_diterima = $_POST['tanggal_diterima'];
        $id_kategori = $_POST['id_kategori'];
        $id_sifat = $_POST['id_sifat'];
        $file_lama = $_POST['file_lama'];
        $file_surat_info = $_FILES['file_surat'];

        // Validasi dasar
        if (empty($id_surat) || empty($judul_surat) || empty($nomor_surat) || empty($asal_surat) || empty($tanggal_surat) || empty($tanggal_diterima) || empty($id_kategori) || empty($id_sifat)) {
            throw new Exception("Semua field wajib diisi.");
        }

        $file_surat_name = $file_lama; // Defaultnya gunakan nama file lama

        // Cek jika ada file BARU yang diupload (UPLOAD_ERR_NO_FILE berarti input file dikosongkan)
        if (isset($file_surat_info) && $file_surat_info['error'] === UPLOAD_ERR_OK) {
            
            // Proses Upload File Baru
            $file_ext = strtolower(pathinfo($file_surat_info['name'], PATHINFO_EXTENSION));
            $original_name_without_ext = pathinfo($file_surat_info['name'], PATHINFO_FILENAME);
            $safe_original_name = preg_replace("/[^a-zA-Z0-9_-]/", "_", $original_name_without_ext);
            $id_uploader = $_SESSION['user_id'];
            $file_surat_name = $id_uploader . '_' . time() . '_' . $safe_original_name . '.' . $file_ext;
            $upload_file_path = $upload_dir . $file_surat_name; // Tetapkan path untuk error handling

            $allowed_types = ['pdf', 'doc', 'docx'];
            if (!in_array($file_ext, $allowed_types)) { throw new Exception("Format file baru tidak diizinkan."); }
            $max_file_size = 5 * 1024 * 1024;
            if ($file_surat_info['size'] > $max_file_size) { throw new Exception("Ukuran file baru melebihi 5MB."); }
            
            // Pindahkan file BARU
            if (move_uploaded_file($file_surat_info['tmp_name'], $upload_file_path)) {
                // Jika berhasil upload file BARU, HAPUS file LAMA
                $file_lama_path = $upload_dir . $file_lama;
                if (!empty($file_lama) && file_exists($file_lama_path)) {
                    unlink($file_lama_path);
                }
            } else {
                throw new Exception("Gagal memindahkan file upload baru.");
            }
        } // Akhir dari blok 'jika ada file baru'

        // Update data ke Database
        $stmt_update = $db->prepare(
            "UPDATE surat_masuk SET 
             judul_surat = ?, nomor_surat = ?, asal_surat = ?, tanggal_surat = ?, 
             tanggal_diterima = ?, id_kategori = ?, id_sifat = ?, file_surat = ?
             WHERE id = ?"
        );
        $stmt_update->execute([
            $judul_surat, $nomor_surat, $asal_surat, $tanggal_surat, $tanggal_diterima, 
            $id_kategori, $id_sifat, $file_surat_name, $id_surat
        ]);
        
        $_SESSION['surat_success'] = "Data surat masuk berhasil diperbarui.";
        $redirect_page = 'surat_masuk.php'; // Ke daftar setelah sukses
    }
    
    // --- PROSES HAPUS SURAT MASUK ---
    else if (isset($_GET['hapus_surat'])) {
        $id_surat_hapus = $_GET['id'];
        $redirect_page = 'surat_masuk.php'; // Selalu kembali ke daftar

        if (empty($id_surat_hapus)) {
            throw new Exception("ID Surat tidak ditemukan.");
        }

        // Ambil nama file sebelum menghapus record database
        $stmt_get_file = $db->prepare("SELECT file_surat FROM surat_masuk WHERE id = ?");
        $stmt_get_file->execute([$id_surat_hapus]);
        $file_to_delete = $stmt_get_file->fetchColumn();

        // Hapus record dari database
        $stmt_delete = $db->prepare("DELETE FROM surat_masuk WHERE id = ?");
        $stmt_delete->execute([$id_surat_hapus]);

        // Jika record berhasil dihapus, hapus juga filenya
        if ($stmt_delete->rowCount() > 0 && !empty($file_to_delete)) {
            $file_path_to_delete = $upload_dir . $file_to_delete;
            if (file_exists($file_path_to_delete)) {
                unlink($file_path_to_delete);
            }
        }
        
        $_SESSION['surat_success'] = "Surat masuk berhasil dihapus.";
    }

    else {
        // Jika tidak ada aksi yang cocok (misal akses langsung ke file ini)
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
             $_SESSION['surat_error'] = "Aksi tidak dikenali.";
             $redirect_page = 'surat_masuk.php';
        }
    }


} catch (Exception $e) {
    $_SESSION['surat_error'] = $e->getMessage();
    
    // Jika error terjadi saat UPLOAD, hapus file yang mungkin terlanjur diupload
    if (!empty($upload_file_path) && file_exists($upload_file_path)) {
        unlink($upload_file_path);
    }
}

// Redirect ke halaman yang sesuai
header('Location: ' . $redirect_page);
exit;
?>