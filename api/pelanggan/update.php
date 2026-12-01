<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']));
}

$id      = (int)($_POST['id'] ?? 0);
$nama    = trim($_POST['nama'] ?? '');
$telepon = trim($_POST['telepon'] ?? '');
$alamat  = trim($_POST['alamat'] ?? '');
$errors  = [];

if ($id <= 0) {
    http_response_code(422);
    exit(json_encode(['success' => false, 'message' => 'ID pelanggan tidak valid.']));
}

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
    $pdo = getDB();

    $cek = $pdo->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = :id');
    $cek->execute([':id' => $id]);
    if (!$cek->fetchColumn()) {
        http_response_code(404);
        exit(json_encode(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.']));
    }

    $stmt = $pdo->prepare(
        'UPDATE pelanggan
            SET nama_pelanggan = :nama, no_telepon = :telepon, alamat = :alamat
          WHERE id_pelanggan = :id'
    );
    $stmt->execute([
        ':nama'    => $nama,
        ':telepon' => $telepon,
        ':alamat'  => $alamat,
        ':id'      => $id,
    ]);

    echo json_encode(['success' => true, 'message' => 'Data pelanggan berhasil diperbarui.']);
} catch (Throwable $e) {
    error_log('[CAMRENT pelanggan] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
}