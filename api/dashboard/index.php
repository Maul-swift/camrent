<?php
header('Content-Type: application/json');
require_once '../../config/database.php';

// Sesuaikan variabel koneksi ($conn atau $pdo) berdasarkan isi config/database.php
try {
    // 1. Total Pendapatan Hari Ini (dari tabel pembayaran yang berhasil hari ini)
    $sqlPendapatan = "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total 
                      FROM pembayaran 
                      WHERE DATE(tanggal_bayar) = CURDATE() 
                        AND status = 'berhasil' 
                        AND jenis_pembayaran IN ('sewa', 'denda')";

    // 2. Total Stok Kamera Aktif
    $sqlTotalKamera = "SELECT COALESCE(SUM(stok_total), 0) AS total FROM kamera WHERE aktif = 1";

    // 3. Jumlah Unit Sedang Disewa (transaksi berstatus 'berjalan')
    $sqlSedangDisewa = "SELECT COALESCE(SUM(dp.jumlah), 0) AS total 
                        FROM detail_penyewaan dp
                        JOIN penyewaan p ON dp.id_sewa = p.id_sewa
                        WHERE p.status = 'berjalan'";

    // 4. Total Pelanggan
    $sqlPelanggan = "SELECT COUNT(*) AS total FROM pelanggan";

    // 5. 5 Transaksi Terbaru
    $sqlTransaksi = "SELECT 
                        p.kode_sewa,
                        pl.nama_pelanggan,
                        p.total_biaya_sewa,
                        GROUP_CONCAT(k.nama_kamera SEPARATOR ', ') AS daftar_kamera
                     FROM penyewaan p
                     JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
                     LEFT JOIN detail_penyewaan dp ON p.id_sewa = dp.id_sewa
                     LEFT JOIN kamera k ON dp.id_kamera = k.id_kamera
                     GROUP BY p.id_sewa
                     ORDER BY p.id_sewa DESC
                     LIMIT 5";

    // Eksekusi menggunakan MySQLi ($conn) atau PDO ($pdo) secara otomatis
    if (isset($conn) && $conn instanceof mysqli) {
        $pendapatan   = $conn->query($sqlPendapatan)->fetch_assoc()['total'];
        $totalKamera  = $conn->query($sqlTotalKamera)->fetch_assoc()['total'];
        $sedangDisewa = $conn->query($sqlSedangDisewa)->fetch_assoc()['total'];
        $pelanggan    = $conn->query($sqlPelanggan)->fetch_assoc()['total'];

        $resTrx = $conn->query($sqlTransaksi);
        $transaksiTerbaru = [];
        while ($row = $resTrx->fetch_assoc()) {
            $transaksiTerbaru[] = $row;
        }
    } elseif (isset($pdo) && $pdo instanceof PDO) {
        $pendapatan       = $pdo->query($sqlPendapatan)->fetchColumn();
        $totalKamera      = $pdo->query($sqlTotalKamera)->fetchColumn();
        $sedangDisewa     = $pdo->query($sqlSedangDisewa)->fetchColumn();
        $pelanggan        = $pdo->query($sqlPelanggan)->fetchColumn();
        $transaksiTerbaru = $pdo->query($sqlTransaksi)->fetchAll(PDO::FETCH_ASSOC);
    } else {
        throw new Exception("Variabel koneksi database tidak ditemukan di config/database.php");
    }

    $tersedia = max(0, (int)$totalKamera - (int)$sedangDisewa);

    echo json_encode([
        'status' => 'success',
        'data' => [
            'pendapatan_hari_ini' => (float)$pendapatan,
            'total_kamera'        => (int)$totalKamera,
            'tersedia'            => $tersedia,
            'sedang_disewa'       => (int)$sedangDisewa,
            'total_pelanggan'     => (int)$pelanggan,
            'transaksi_terbaru'   => $transaksiTerbaru
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}