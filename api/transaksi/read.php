<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/_response.php';

try {
    $keyword = trim((string)($_GET['q'] ?? ''));
    $sql = "
        SELECT
            s.id_sewa,
            s.kode_sewa,
            s.tanggal_sewa,
            s.tanggal_rencana_kembali,
            s.total_biaya_sewa,
            s.uang_jaminan,
            s.status,
            p.nama_pelanggan,
            COALESCE(d.daftar_kamera, '-') AS daftar_kamera,
            COALESCE(pay.pembayaran_berhasil, 0) AS pembayaran_berhasil
        FROM penyewaan s
        INNER JOIN pelanggan p ON p.id_pelanggan = s.id_pelanggan
        LEFT JOIN (
            SELECT
                dp.id_sewa,
                GROUP_CONCAT(
                    CONCAT(k.nama_kamera, ' (', dp.jumlah, ' unit)')
                    ORDER BY k.nama_kamera SEPARATOR ', '
                ) AS daftar_kamera
            FROM detail_penyewaan dp
            INNER JOIN kamera k ON k.id_kamera = dp.id_kamera
            GROUP BY dp.id_sewa
        ) d ON d.id_sewa = s.id_sewa
        LEFT JOIN (
            SELECT id_sewa, SUM(jumlah_bayar) AS pembayaran_berhasil
            FROM pembayaran
            WHERE jenis_pembayaran = 'sewa' AND status = 'berhasil'
            GROUP BY id_sewa
        ) pay ON pay.id_sewa = s.id_sewa
    ";
    $params = [];
    if ($keyword !== '') {
        $sql .= " WHERE s.kode_sewa LIKE :kode
                  OR p.nama_pelanggan LIKE :pelanggan
                  OR CAST(s.id_sewa AS CHAR) LIKE :id";
        $like = '%' . $keyword . '%';
        $params = ['kode' => $like, 'pelanggan' => $like, 'id' => $like];
    }
    $sql .= " ORDER BY s.id_sewa DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    transaksi_json(200, ['success' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log('CAMRENT transaction read API: ' . $e->getMessage());
    transaksi_json(500, ['success' => false, 'message' => 'Riwayat transaksi tidak dapat dimuat.']);
}
