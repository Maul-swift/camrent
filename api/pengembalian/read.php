<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    json_response(false, 'Metode request tidak diizinkan.', null, 405);
}

try {
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) > 100) {
        $q = mb_substr($q, 0, 100);
    }

    $idSewa = null;
    if (isset($_GET['id_sewa']) && $_GET['id_sewa'] !== '') {
        $idSewa = filter_var($_GET['id_sewa'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idSewa === false) {
            json_response(false, 'ID transaksi tidak valid.', null, 422);
        }
    }

    $today = new DateTimeImmutable('today');
    $acuan = $today;
    if (isset($_GET['tanggal']) && $_GET['tanggal'] !== '') {
        $acuan = parse_date_ymd($_GET['tanggal']);
        if ($acuan === null) {
            json_response(false, 'Format tanggal tidak valid (gunakan YYYY-MM-DD).', null, 422);
        }
    }

    $pdo = db();

    $sql = "SELECT p.id_sewa, p.kode_sewa, p.tanggal_sewa, p.tanggal_rencana_kembali,
                   p.total_biaya_sewa, p.uang_jaminan, p.status,
                   pl.nama_pelanggan, pl.no_telepon
              FROM penyewaan p
              JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
         LEFT JOIN pengembalian pg ON pg.id_sewa = p.id_sewa
             WHERE p.status = 'berlangsung'
               AND pg.id_sewa IS NULL";
    $params = [];

    if ($idSewa !== null) {
        $sql .= ' AND p.id_sewa = :id_sewa';
        $params[':id_sewa'] = $idSewa;
    }

    if ($q !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';
        $sql .= " AND (p.kode_sewa LIKE :q1 ESCAPE '|' OR pl.nama_pelanggan LIKE :q2 ESCAPE '|')";
        $params[':q1'] = $like;
        $params[':q2'] = $like;
    }

    $sql .= ' ORDER BY p.tanggal_rencana_kembali ASC, p.id_sewa ASC LIMIT 50';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $items = [];
    if ($rows) {
        $ids = array_map('intval', array_column($rows, 'id_sewa'));
        $in  = implode(',', array_fill(0, count($ids), '?'));

        $stmtItem = $pdo->prepare(
            "SELECT d.id_sewa, d.id_detail, d.id_kamera, d.jumlah,
                    k.nama_kamera, k.merek
               FROM detail_penyewaan d
               JOIN kamera k ON k.id_kamera = d.id_kamera
              WHERE d.id_sewa IN ($in)
              ORDER BY d.id_detail ASC"
        );
        $stmtItem->execute($ids);

        foreach ($stmtItem->fetchAll() as $it) {
            $items[(int) $it['id_sewa']][] = [
                'id_detail'   => (int) $it['id_detail'],
                'id_kamera'   => (int) $it['id_kamera'],
                'nama_kamera' => $it['nama_kamera'],
                'merek'       => $it['merek'],
                'jumlah'      => (int) $it['jumlah'],
            ];
        }
    }

    $data = [];
    foreach ($rows as $r) {
        $list      = $items[(int) $r['id_sewa']] ?? [];
        $totalUnit = array_sum(array_column($list, 'jumlah'));

        $rencana   = new DateTimeImmutable($r['tanggal_rencana_kembali']);
        $terlambat = $acuan > $rencana ? (int) $rencana->diff($acuan)->days : 0;

        $data[] = [
            'id_sewa'                 => (int) $r['id_sewa'],
            'kode_sewa'               => $r['kode_sewa'],
            'status'                  => $r['status'],
            'status_label'            => 'Sedang sewa',
            'nama_pelanggan'          => $r['nama_pelanggan'],
            'no_telepon'              => $r['no_telepon'],
            'tanggal_sewa'            => $r['tanggal_sewa'],
            'tanggal_rencana_kembali' => $r['tanggal_rencana_kembali'],
            'total_biaya_sewa'        => (float) $r['total_biaya_sewa'],
            'uang_jaminan'            => (float) $r['uang_jaminan'],
            'items'                   => $list,
            'total_unit'              => $totalUnit,
            'hari_terlambat'          => $terlambat,
        ];
    }

    json_response(true, count($data) . ' transaksi ditemukan.', $data);
} catch (Throwable $e) {
    error_log('[pengembalian/read] ' . $e->getMessage());
    json_response(false, 'Terjadi kesalahan pada server saat mengambil data.', null, 500);
}
