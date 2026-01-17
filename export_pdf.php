<?php
// 1. Panggil Penjaga & Koneksi
// (Kita "pinjam" hak akses dari 'laporan')
include 'utils/auth_check.php';
check_menu_access('laporan'); 
include 'config/database.php';

// 2. Muat Library FPDF
require 'lib/fpdf.php';

// --- 3. LOGIKA PENGAMBILAN DATA (SAMA SEPERTI laporan.php) ---
$tanggal_mulai = $_GET['tgl_mulai'] ?? date('Y-m-d', strtotime('-30 days'));
$tanggal_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$hasil_gabungan = [];

try {
    $sql_masuk = "(
        SELECT 
            sm.id, sm.judul_surat, sm.nomor_surat, sm.asal_surat AS pihak_terkait, 
            sm.tanggal_diterima AS tanggal_relevan, 
            'Masuk' AS tipe_surat,
            sm.status AS status_surat,
            COUNT(dt.id) AS total_disposisi,
            SUM(CASE WHEN dt.status_tindak_lanjut = 'Selesai Dikerjakan' THEN 1 ELSE 0 END) AS total_selesai
        FROM surat_masuk sm
        LEFT JOIN disposisi d ON sm.id = d.id_surat_masuk
        LEFT JOIN disposisi_tujuan dt ON d.id = dt.id_disposisi
        WHERE sm.tanggal_diterima BETWEEN :tgl_mulai AND :tgl_selesai
        GROUP BY sm.id
    )";
    $sql_keluar = "(
        SELECT 
            sk.id, sk.judul_surat, sk.nomor_surat, sk.tujuan_surat AS pihak_terkait, 
            sk.tanggal_kirim AS tanggal_relevan, 
            'Keluar' AS tipe_surat,
            'N/A' AS status_surat, NULL AS total_disposisi, NULL AS total_selesai
        FROM surat_keluar sk
        WHERE sk.tanggal_kirim BETWEEN :tgl_mulai AND :tgl_selesai
    )";
    $sql_union = $sql_masuk . " UNION ALL " . $sql_keluar . " ORDER BY tanggal_relevan DESC";
    
    $stmt_union = $db->prepare($sql_union);
    $stmt_union->execute(['tgl_mulai' => $tanggal_mulai, 'tgl_selesai' => $tanggal_selesai]);
    $hasil_gabungan = $stmt_union->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Gagal mengambil data untuk PDF: " . $e->getMessage());
}

// --- 4. BUAT KELAS PDF KUSTOM (untuk Header & Footer) ---
class PDF extends FPDF
{
    // Header Halaman
    function Header()
    {
        // --- (PERBAIKAN FONT) ---
        // Ini adalah baris 57 yang menyebabkan error. Sudah diganti ke Arial.
        $this->SetFont('Arial','B',14); // Menggunakan Arial (built-in)
        $this->Cell(0, 10, 'Laporan Surat Gabungan - SIKAP', 0, 1, 'C');
        
        $tgl_mulai = date('d M Y', strtotime($_GET['tgl_mulai'] ?? ''));
        $tgl_selesai = date('d M Y', strtotime($_GET['tgl_selesai'] ?? ''));
        $this->SetFont('Arial','',10); // Menggunakan Arial (built-in)
        $this->Cell(0, 7, "Periode: $tgl_mulai s/d $tgl_selesai", 0, 1, 'C');
        
        $this->Ln(5); // Jarak
    }

    // Footer Halaman
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8); // Menggunakan Arial (built-in)
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // Fungsi Tabel Kustom
    function BuatTabel($header, $data)
    {
        $this->SetFillColor(230, 230, 230);
        $this->SetTextColor(0);
        $this->SetDrawColor(128, 128, 128);
        $this->SetFont('Arial','B',9); // Menggunakan Arial (built-in)
        
        $w = [18, 40, 70, 40, 25, 50]; 
        
        // Header Tabel
        for($i = 0; $i < count($header); $i++) {
            $this->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
        }
        $this->Ln();

        // Data Baris
        $this->SetFont('Arial','',8); // Menggunakan Arial (built-in)
        $fill = false; 
        foreach($data as $row)
        {
            // Tentukan status disposisi
            if ($row['tipe_surat'] == 'Keluar') {
                $status_disposisi = '-';
            } else {
                if ($row['total_disposisi'] == 0) {
                    $status_disposisi = 'Belum Didisposisi';
                } else {
                    $status_disposisi = (int)$row['total_selesai'] . ' / ' . (int)$row['total_disposisi'] . ' Selesai';
                }
            }

            // Data untuk setiap sel
            $this->Cell($w[0], 6, $row['tipe_surat'], 'LR', 0, 'C', $fill);
            $this->Cell($w[1], 6, $this->TruncateText($row['nomor_surat'], $w[1]), 'LR', 0, 'L', $fill);
            $this->Cell($w[2], 6, $this->TruncateText($row['judul_surat'], $w[2]), 'LR', 0, 'L', $fill);
            $this->Cell($w[3], 6, $this->TruncateText($row['pihak_terkait'], $w[3]), 'LR', 0, 'L', $fill);
            $this->Cell($w[4], 6, date('d-m-Y', strtotime($row['tanggal_relevan'])), 'LR', 0, 'C', $fill);
            $this->Cell($w[5], 6, $status_disposisi, 'LR', 0, 'L', $fill);
            $this->Ln();
            $fill = !$fill;
        }
        $this->Cell(array_sum($w), 0, '', 'T');
    }
    
    // Fungsi bantu untuk memotong teks
    function TruncateText($text, $width)
    {
        $maxChars = $width / 2; 
        if (strlen($text) > $maxChars) {
            return substr($text, 0, $maxChars) . '...';
        }
        return $text;
    }
}

// --- 5. EKSEKUSI PEMBUATAN PDF ---

$pdf = new PDF('L', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10); // Menggunakan Arial (built-in)

$header_tabel = ['Tipe', 'Nomor Surat', 'Judul Surat', 'Pihak Terkait', 'Tanggal', 'Status Disposisi'];

$pdf->BuatTabel($header_tabel, $hasil_gabungan);

$nama_file = "Laporan_SIKAP_" . date('Ymd_His') . ".pdf";
$pdf->Output('D', $nama_file); 
exit;
?>