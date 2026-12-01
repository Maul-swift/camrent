<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/_response.php';

try {
    $keyword = trim((string)($_GET['q'] ?? ''));
    $sql = "SELECT id_pelanggan, nama_pelanggan, no_telepon, alamat
            FROM pelanggan";
    $params = [];
    if ($keyword !== '') {
        $sql .= " WHERE CAST(id_pelanggan AS CHAR) LIKE :id
                  OR nama_pelanggan LIKE :nama
                  OR COALESCE(no_telepon, '') LIKE :telepon";
        $params = [
            'id' => '%' . $keyword . '%',
            'nama' => '%' . $keyword . '%',
            'telepon' => '%' . $keyword . '%'
        ];
    }
    $sql .= " ORDER BY nama_pelanggan ASC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    transaksi_json(200, ['success' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log('CAMRENT customers API: ' . $e->getMessage());
    transaksi_json(500, ['success' => false, 'message' => 'Data pelanggan tidak dapat dimuat.']);
}
