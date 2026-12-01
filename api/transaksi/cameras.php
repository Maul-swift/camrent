<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/_response.php';

$start = $_GET['tanggal_sewa'] ?? date('Y-m-d');
$end = $_GET['tanggal_kembali'] ?? $start;
if (!transaksi_valid_date($start) || !transaksi_valid_date($end) || $end <= $start) {
    transaksi_json(422, ['success' => false, 'message' => 'Tanggal sewa dan rencana kembali tidak valid.']);
}
$keyword = trim((string)($_GET['q'] ?? ''));

try {
    $sql = "
        SELECT
            k.id_kamera,
            k.nama_kamera,
            k.merek,
            k.harga_sewa_harian,
            k.stok_total,
            kat.nama_kategori,
            GREATEST(
                k.stok_total - COALESCE((
                    SELECT SUM(GREATEST(dp.jumlah - COALESCE(ret.jumlah_kembali, 0), 0))
                    FROM detail_penyewaan dp
                    INNER JOIN penyewaan s ON s.id_sewa = dp.id_sewa
                    LEFT JOIN (
                        SELECT id_detail, SUM(jumlah_kembali) AS jumlah_kembali
                        FROM detail_pengembalian
                        GROUP BY id_detail
                    ) ret ON ret.id_detail = dp.id_detail
                    WHERE dp.id_kamera = k.id_kamera
                      AND s.status = 'berlangsung'
                      AND s.tanggal_sewa <= :tanggal_akhir
                      AND s.tanggal_rencana_kembali >= :tanggal_awal
                ), 0),
                0
            ) AS stok_tersedia
        FROM kamera k
        INNER JOIN kategori kat ON kat.id_kategori = k.id_kategori
        WHERE k.aktif = 1
          AND k.stok_total > 0
          AND (
            :keyword_empty = ''
            OR CAST(k.id_kamera AS CHAR) LIKE :id_kamera
            OR k.nama_kamera LIKE :nama_kamera
            OR COALESCE(k.merek, '') LIKE :merek
            OR kat.nama_kategori LIKE :kategori
          )
        HAVING stok_tersedia > 0
        ORDER BY k.nama_kamera ASC
        LIMIT 100
    ";
    $like = '%' . $keyword . '%';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'tanggal_awal' => $start,
        'tanggal_akhir' => $end,
        'keyword_empty' => $keyword,
        'id_kamera' => $like,
        'nama_kamera' => $like,
        'merek' => $like,
        'kategori' => $like
    ]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['id_kamera'] = (int)$row['id_kamera'];
        $row['harga_sewa_harian'] = (float)$row['harga_sewa_harian'];
        $row['stok_total'] = (int)$row['stok_total'];
        $row['stok_tersedia'] = (int)$row['stok_tersedia'];
    }
    unset($row);
    transaksi_json(200, ['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('CAMRENT cameras API: ' . $e->getMessage());
    transaksi_json(500, ['success' => false, 'message' => 'Data kamera tidak dapat dimuat. Periksa relasi kategori dan tabel inventaris.']);
}
