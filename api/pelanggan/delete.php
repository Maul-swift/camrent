<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']));
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    exit(json_encode(['success' => false, 'message' => 'ID pelanggan tidak valid.']));
}

try {
    $stmt = getDB()->prepare('DELETE FROM pelanggan WHERE id_pelanggan = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit(json_encode(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.']));
    }

    echo json_encode(['success' => true, 'message' => 'Pelanggan berhasil dihapus.']);
} catch (PDOException $e) {
    // 23000 = pelanggan masih dipakai di tabel lain (mis. transaksi)
    if ($e->getCode() === '23000') {
        http_response_code(409);
        exit(json_encode([
            'success' => false,
            'message' => 'Pelanggan tidak bisa dihapus karena masih memiliki data transaksi.',
        ]));
    }
    error_log('[CAMRENT pelanggan] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
}