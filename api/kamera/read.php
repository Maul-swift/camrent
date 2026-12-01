<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

try {

    $keyword = trim($_GET['keyword'] ?? '');
    $kategori = $_GET['id_kategori'] ?? '';

    $sql = "
        SELECT
            k.id_kamera,
            k.nama_kamera,
            k.merek,
            k.harga_sewa_harian,
            k.stok_total,
            k.kondisi,
            k.id_kategori,
            kt.nama_kategori
        FROM kamera k
        INNER JOIN kategori kt
            ON k.id_kategori = kt.id_kategori
        WHERE k.aktif = 1
    ";

    $params = [];

    if ($keyword !== '') {

        $sql .= "
            AND (
                k.nama_kamera LIKE :nama
                OR k.merek LIKE :merek
            )
        ";

        $params[':nama'] = "%$keyword%";
        $params[':merek'] = "%$keyword%";
    }

    if ($kategori !== '' && ctype_digit((string)$kategori)) {

        $sql .= " AND k.id_kategori = :kategori";

        $params[':kategori'] = (int)$kategori;
    }

    $sql .= " ORDER BY k.id_kamera ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $data = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'message' => 'Data kamera berhasil diambil',
        'total' => count($data),
        'data' => $data
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data kamera'
    ]);

}
