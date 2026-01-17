<?php
session_start();
include 'config/database.php'; // $db dan fungsi notifikasi sudah ada

// --- PENTING: Keamanan & Hak Akses ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_verified']) || $_SESSION['is_verified'] != 1) {
    header('Location: ' . (isset($_SESSION['user_id']) ? 'profil.php' : 'login.php'));
    exit;
}

$upload_dir = 'uploads/disposisi/';
$upload_file_path = null;
$redirect_page = 'disposisi.php';

try {
    // --- AKSI 1: KIRIM DISPOSISI (Pimpinan/Admin) ---
    if (isset($_POST['kirim_disposisi'])) {
        // (Cek Role Pimpinan/Admin)
        if ($_SESSION['id_role'] != 1 && $_SESSION['id_role'] != 2) {
            throw new Exception("Anda tidak memiliki hak akses untuk membuat disposisi.");
        }
        
        $id_surat_masuk = $_POST['id_surat_masuk'];
        $id_pengirim = $_SESSION['user_id'];
        $nama_pengirim = $_SESSION['nama_lengkap']; // Nama Pimpinan/Admin
        $catatan_disposisi = $_POST['catatan_disposisi'] ?? null;
        $id_instruksi = $_POST['id_instruksi'] ?? null;
        $tujuan_unit_ids = $_POST['tujuan_unit_ids'] ?? [];
        $file_lampiran_info = $_FILES['file_lampiran_disposisi'];
        
        $redirect_page = 'buat_disposisi.php?id=' . $id_surat_masuk;

        if (empty($id_surat_masuk)) { throw new Exception("ID Surat tidak valid."); }
        if (empty($tujuan_unit_ids)) { throw new Exception("Anda harus memilih minimal satu unit kerja tujuan."); }

        // Ambil judul surat untuk notifikasi
        $stmt_surat = $db->prepare("SELECT judul_surat FROM surat_masuk WHERE id = ?");
        $stmt_surat->execute([$id_surat_masuk]);
        $judul_surat = $stmt_surat->fetchColumn();
        $judul_surat_safe = htmlspecialchars($judul_surat);

        $file_lampiran_name = null;
        if (isset($file_lampiran_info) && $file_lampiran_info['error'] === UPLOAD_ERR_OK) {
            // ... (logika upload file Anda sudah benar) ...
            $file_ext = strtolower(pathinfo($file_lampiran_info['name'], PATHINFO_EXTENSION));
            if ($file_ext != 'pdf') { throw new Exception("Hanya file format PDF yang diizinkan."); }
            $original_name_without_ext = pathinfo($file_lampiran_info['name'], PATHINFO_FILENAME);
            $safe_original_name = preg_replace("/[^a-zA-Z0-9_-]/", "_", $original_name_without_ext);
            $file_lampiran_name = $id_pengirim . '_disp_' . time() . '_' . $safe_original_name . '.' . $file_ext;
            $upload_file_path = $upload_dir . $file_lampiran_name;
            if (!move_uploaded_file($file_lampiran_info['tmp_name'], $upload_file_path)) {
                throw new Exception("Gagal memindahkan file lampiran disposisi.");
            }
        } 

        // --- Transaksi Database ---
        $db->beginTransaction();
        $stmt_disp = $db->prepare("INSERT INTO disposisi (id_surat_masuk, id_pengirim, catatan_disposisi, id_instruksi, file_lampiran_disposisi) VALUES (?, ?, ?, ?, ?)");
        $stmt_disp->execute([$id_surat_masuk, $id_pengirim, $catatan_disposisi, $id_instruksi, $file_lampiran_name]);
        $id_disposisi_baru = $db->lastInsertId();
        
        $stmt_tujuan = $db->prepare("INSERT INTO disposisi_tujuan (id_disposisi, id_unit_tujuan) VALUES (?, ?)");
        $stmt_staf = $db->prepare("SELECT id FROM users WHERE id_unit_kerja = ? AND id_role = 3"); // Cari Staf (Role 3)

        // --- (BARU) PICU NOTIFIKASI SAAT KIRIM ---
        // Sesuai rancangan 5.4: "Menerima disposisi baru"
        foreach ($tujuan_unit_ids as $id_unit) {
            // 1. Simpan tujuan
            $stmt_tujuan->execute([$id_disposisi_baru, $id_unit]);
            $id_disposisi_tujuan_baru = $db->lastInsertId();
            
            // 2. Siapkan notifikasi
            $pesan_notif = "Disposisi baru: '$judul_surat_safe' dari $nama_pengirim.";
            $link_notif = "detail_disposisi.php?id=" . $id_disposisi_tujuan_baru;
            
            // 3. Ambil semua ID Staf di unit tersebut
            $stmt_staf->execute([$id_unit]);
            $staf_ids = $stmt_staf->fetchAll(PDO::FETCH_COLUMN);
            
            // 4. Kirim notif ke semua staf di unit itu
            foreach ($staf_ids as $id_staf) {
                buat_notifikasi($db, $id_staf, $pesan_notif, $link_notif);
            }
        }
        // --- AKHIR BLOK NOTIFIKASI ---
        
        $stmt_update_surat = $db->prepare("UPDATE surat_masuk SET status = 'Didisposisikan' WHERE id = ?");
        $stmt_update_surat->execute([$id_surat_masuk]);
        
        $db->commit();
        
        $_SESSION['disposisi_success'] = "Disposisi berhasil dikirim.";
        $redirect_page = 'disposisi.php';

    } 
    // --- AKSI 2: TINDAK LANJUT STAF ---
    else if (isset($_POST['selesai_dikerjakan'])) {
        // (Cek Role Staf (3))
        if ($_SESSION['id_role'] != 3) {
            throw new Exception("Hanya Staf yang dapat melakukan tindak lanjut.");
        }
        
        $id_disposisi_tujuan = $_POST['id_disposisi_tujuan'];
        $catatan_tindak_lanjut = $_POST['catatan_tindak_lanjut'] ?? null;
        $user_unit_kerja_id = $_SESSION['id_unit_kerja'];
        $nama_staf_pelaksana = $_SESSION['nama_lengkap'];
        
        $redirect_page = 'detail_disposisi.php?id=' . $id_disposisi_tujuan;

        if (empty($id_disposisi_tujuan)) {
            throw new Exception("ID Disposisi tidak valid.");
        }

        // --- (BARU) Ambil info untuk notifikasi SEBELUM update ---
        $stmt_info = $db->prepare(
            "SELECT d.id_pengirim, sm.judul_surat, d.id_surat_masuk 
             FROM disposisi_tujuan dt
             JOIN disposisi d ON dt.id_disposisi = d.id
             JOIN surat_masuk sm ON d.id_surat_masuk = sm.id
             WHERE dt.id = ? AND dt.id_unit_tujuan = ?"
        );
        $stmt_info->execute([$id_disposisi_tujuan, $user_unit_kerja_id]);
        $info = $stmt_info->fetch(PDO::FETCH_ASSOC);

        if (!$info) {
             throw new Exception("Disposisi tidak ditemukan untuk unit Anda.");
        }
        // --- AKHIR AMBIL INFO ---

        // Update record
        $stmt = $db->prepare(
            "UPDATE disposisi_tujuan 
             SET status_tindak_lanjut = 'Selesai Dikerjakan', 
                 catatan_tindak_lanjut = ?, 
                 tanggal_selesai = NOW()
             WHERE id = ? AND id_unit_tujuan = ?"
        );
        $stmt->execute([$catatan_tindak_lanjut, $id_disposisi_tujuan, $user_unit_kerja_id]);

        if ($stmt->rowCount() > 0) {
            // --- (BARU) PICU NOTIFIKASI "SELESAI" ---
            // Sesuai rancangan 5.4: "Disposisi telah 'Selesai Dikerjakan'"
            $id_pengirim = $info['id_pengirim'];
            $judul_surat_safe = htmlspecialchars($info['judul_surat']);
            $pesan_notif = "Tindak lanjut untuk '$judul_surat_safe' telah diselesaikan oleh $nama_staf_pelaksana.";
            $link_notif = "detail_surat_masuk.php?id=" . $info['id_surat_masuk'];
            
            buat_notifikasi($db, $id_pengirim, $pesan_notif, $link_notif);
            // --- AKHIR BLOK NOTIFIKASI ---

            $_SESSION['disposisi_success'] = "Tugas disposisi telah ditandai selesai.";
        } else {
             throw new Exception("Gagal memperbarui status (mungkin sudah selesai).");
        }
        
    } else {
        throw new Exception("Aksi tidak valid.");
    }

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if (!empty($upload_file_path) && file_exists($upload_file_path)) {
        unlink($upload_file_path);
    }
    
    $_SESSION['disposisi_error'] = $e->getMessage();
    
    // Penanganan redirect error
    if (isset($_POST['kirim_disposisi'])) {
        $redirect_page = 'buat_disposisi.php?id=' . $_POST['id_surat_masuk'];
    } else if (isset($_POST['selesai_dikerjakan'])) {
        $redirect_page = 'detail_disposisi.php?id=' . $_POST['id_disposisi_tujuan'];
    } else {
        $redirect_page = 'disposisi.php';
    }
}

header('Location: ' . $redirect_page);
exit;
?>