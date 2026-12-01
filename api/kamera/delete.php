<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

function response($success, $message, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(false, 'Method tidak diizinkan', 405);
}

$idKamera = filter_var(
    $_POST['id_kamera'] ?? '',
    FILTER_VALIDATE_INT
);

if ($idKamera === false || $idKamera <= 0) {
    response(false, 'ID kamera tidak valid', 422);
}

try {

    $query = $pdo->prepare("
        UPDATE kamera
        SET aktif = 0
        WHERE id_kamera = ?
        AND aktif = 1
    ");

    $query->execute([$idKamera]);

    if ($query->rowCount() === 0) {
        response(false, 'Kamera tidak ditemukan', 404);
    }

    response(true, 'Kamera berhasil dihapus');

} catch (PDOException $e) {

    response(false, 'Gagal menghapus kamera', 500);

}