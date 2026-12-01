<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

try {
    $q        = trim($_GET['q'] ?? '');
    $pageSize = min(50, max(1, (int)($_GET['rows'] ?? 10)));
    $page     = max(1, (int)($_GET['page'] ?? 1));

    $where  = '';
    $params = [];

    if ($q !== '') {
        $like   = '%' . addcslashes($q, '%_\\') . '%';
        $digits = preg_replace('/\D/', '', $q);

        $where = ' WHERE nama_pelanggan LIKE :q1 OR no_telepon LIKE :q2';
        $params[':q1'] = $like;
        $params[':q2'] = $like;

        // supaya "08123456" tetap cocok dengan "0812-3456-7890"
        if ($digits !== '') {
            $where .= " OR REPLACE(REPLACE(no_telepon, '-', ''), ' ', '') LIKE :q3";
            $params[':q3'] = '%' . $digits . '%';
        }
    }

    $pdo = getDB();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pelanggan' . $where);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $pages = max(1, (int)ceil($total / $pageSize));
    $page  = min($page, $pages);
    $start = ($page - 1) * $pageSize;

    $sql = 'SELECT id_pelanggan AS id, nama_pelanggan AS nama,
                   no_telepon AS telepon, alamat
            FROM pelanggan' . $where . '
            ORDER BY nama_pelanggan ASC, id_pelanggan ASC
            LIMIT :lim OFFSET :off';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':lim', $pageSize, PDO::PARAM_INT);
    $stmt->bindValue(':off', $start, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode([
        'success'  => true,
        'total'    => $total,
        'page'     => $page,
        'pages'    => $pages,
        'pageSize' => $pageSize,
        'rows'     => $stmt->fetchAll(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[CAMRENT pelanggan] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan pada server.',
        // PENYEBAB ASLI (khusus uji coba). Hapus baris ini kalau sudah selesai.
        'detail'  => $e->getMessage(),
    ]);
}