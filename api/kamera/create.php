<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
function response($success, $message, $status = 200, $data = null) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(false, 'Method tidak diizinkan', 405);
}

// Mengambil input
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

    // Menyimpan kamera
    $query = $pdo->prepare("
        INSERT INTO kamera (
            id_kategori,
            nama_kamera,
            merek,
            harga_sewa_harian,
            stok_total,
            kondisi,
            aktif
        )
        VALUES (?, ?, ?, ?, ?, ?, 1)
    ");

    $query->execute([
        $idKategori,
        $namaKamera,
        $merek,
        $harga,
        $stok,
        $kondisi
    ]);

    response(
        true,
        'Kamera berhasil ditambahkan',
        201,
        [
            'id_kamera' => $pdo->lastInsertId()
        ]
    );

} catch (PDOException $e) {

    response(false, 'Gagal menyimpan data kamera', 500);

}