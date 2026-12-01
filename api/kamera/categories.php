<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

try {

    $query = $pdo->query("
        SELECT id_kategori, nama_kategori
        FROM kategori
        ORDER BY nama_kategori ASC
    ");

    echo json_encode([
        'success' => true,
        'message' => 'Kategori berhasil diambil',
        'data' => $query->fetchAll()
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil kategori'
    ]);

}
