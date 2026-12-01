<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']));
}

$nama    = trim($_POST['nama'] ?? '');
$telepon = trim($_POST['telepon'] ?? '');
$alamat  = trim($_POST['alamat'] ?? '');
$errors  = [];

if ($nama === '') {
    $errors[] = 'Nama wajib diisi.';
} elseif (mb_strlen($nama) > 100) {
    $errors[] = 'Nama maksimal 100 karakter.';
}

if ($telepon === '') {
    $errors[] = 'Nomor telepon wajib diisi.';
} elseif (!preg_match('/^\+?[0-9][0-9\- ]{6,18}[0-9]$/', $telepon)) {
    $errors[] = 'Nomor telepon tidak valid (hanya angka, spasi, atau tanda -).';
}

if ($alamat === '') {
    $errors[] = 'Alamat wajib diisi.';
} elseif (mb_strlen($alamat) > 255) {
    $errors[] = 'Alamat maksimal 255 karakter.';
}

if ($errors) {
    http_response_code(422);
    exit(json_encode(['success' => false, 'message' => implode(' ', $errors)]));
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO pelanggan (nama_pelanggan, no_telepon, alamat)
         VALUES (:nama, :telepon, :alamat)'
    );
    $stmt->execute([
        ':nama'    => $nama,
        ':telepon' => $telepon,
        ':alamat'  => $alamat,
    ]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Pelanggan berhasil ditambahkan.',
        'id'      => (int)$pdo->lastInsertId(),
    ]);
} catch (Throwable $e) {
    error_log('[CAMRENT pelanggan] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
}