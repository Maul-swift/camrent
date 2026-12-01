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

// Input
$idKamera = filter_var(
    $_POST['id_kamera'] ?? '',
    FILTER_VALIDATE_INT
);

$idKategori = filter_var(
    $_POST['id_kategori'] ?? '',
    FILTER_VALIDATE_INT
);

$namaKamera = trim($_POST['nama_kamera'] ?? '');
$merek = trim($_POST['merek'] ?? '');

$harga = filter_var(
    $_POST['harga_sewa_harian'] ?? '',
    FILTER_VALIDATE_FLOAT
);

$stok = filter_var(
    $_POST['stok_total'] ?? '',
    FILTER_VALIDATE_INT
);

$kondisi = $_POST['kondisi'] ?? 'Baik';

// Validasi
if (
    $idKamera === false || $idKamera <= 0 ||
    $idKategori === false || $idKategori <= 0 ||
    $namaKamera === '' ||
    strlen($namaKamera) > 100 ||
    $merek === '' ||
    strlen($merek) > 50 ||
    $harga === false || $harga <= 0 ||
    $stok === false || $stok < 0 ||
    !in_array($kondisi, ['Baik', 'Rusak'], true)
) {
    response(false, 'Data kamera tidak valid', 422);
}

try {

    // Memastikan kamera tersedia
    $cekKamera = $pdo->prepare("
        SELECT id_kamera
        FROM kamera
        WHERE id_kamera = ? AND aktif = 1
    ");

    $cekKamera->execute([$idKamera]);

    if (!$cekKamera->fetch()) {
        response(false, 'Kamera tidak ditemukan', 404);
    }

    // Memastikan kategori tersedia
    $cekKategori = $pdo->prepare("
        SELECT id_kategori
        FROM kategori
        WHERE id_kategori = ?
    ");

    $cekKategori->execute([$idKategori]);

    if (!$cekKategori->fetch()) {
        response(false, 'Kategori tidak ditemukan', 404);
    }

    // Update data
    $query = $pdo->prepare("
        UPDATE kamera SET
            id_kategori = ?,
            nama_kamera = ?,
            merek = ?,
            harga_sewa_harian = ?,
            stok_total = ?,
            kondisi = ?
        WHERE id_kamera = ? AND aktif = 1
    ");

    $query->execute([
        $idKategori,
        $namaKamera,
        $merek,
        $harga,
        $stok,
        $kondisi,
        $idKamera
    ]);

    response(true, 'Data kamera berhasil diperbarui');

} catch (PDOException $e) {

    response(false, 'Gagal memperbarui data kamera', 500);

}