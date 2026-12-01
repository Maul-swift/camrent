<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/_response.php';

$data = transaksi_json_input();

$idPelanggan = filter_var($data['id_pelanggan'] ?? null, FILTER_VALIDATE_INT);
$tanggalSewa = $data['tanggal_sewa'] ?? null;
$tanggalKembali = $data['tanggal_kembali'] ?? null;
$uangJaminanRaw = $data['uang_jaminan'] ?? 0;
$jumlahBayarRaw = $data['jumlah_bayar'] ?? 0;
$metode = $data['metode'] ?? 'tunai';
$statusPembayaran = $data['status_pembayaran'] ?? 'menunggu';
$kodeSewa = trim((string)($data['kode_sewa'] ?? ''));
$items = $data['items'] ?? [];

if (!$idPelanggan || !transaksi_valid_date($tanggalSewa) ||
    !transaksi_valid_date($tanggalKembali) || $tanggalKembali <= $tanggalSewa) {
    transaksi_json(422, ['success' => false, 'message' => 'Pelanggan dan tanggal penyewaan wajib diisi dengan benar.']);
}
if (!is_numeric($uangJaminanRaw) || !is_numeric($jumlahBayarRaw)) {
    transaksi_json(422, ['success' => false, 'message' => 'Nominal uang jaminan dan pembayaran harus berupa angka.']);
}
$uangJaminan = (float)$uangJaminanRaw;
$jumlahBayar = (float)$jumlahBayarRaw;
if ($uangJaminan < 0 || $jumlahBayar < 0) {
    transaksi_json(422, ['success' => false, 'message' => 'Nominal pembayaran tidak boleh negatif.']);
}
if (!in_array($metode, ['tunai', 'transfer', 'qris', 'lainnya'], true)) {
    transaksi_json(422, ['success' => false, 'message' => 'Metode pembayaran tidak sesuai pilihan database.']);
}
if (!in_array($statusPembayaran, ['berhasil', 'menunggu', 'gagal'], true)) {
    transaksi_json(422, ['success' => false, 'message' => 'Status pembayaran tidak sesuai pilihan database.']);
}
if (!preg_match('/^CR-[A-Z0-9-]{6,24}$/', $kodeSewa)) {
    transaksi_json(422, ['success' => false, 'message' => 'Kode transaksi tidak valid. Silakan muat ulang halaman.']);
}
if (!is_array($items) || count($items) < 1 || count($items) > 30) {
    transaksi_json(422, ['success' => false, 'message' => 'Pilih minimal satu jenis kamera.']);
}

$start = new DateTimeImmutable($tanggalSewa);
$end = new DateTimeImmutable($tanggalKembali);
$durasi = (int)$start->diff($end)->days;
if ($durasi < 1) {
    transaksi_json(422, ['success' => false, 'message' => 'Durasi sewa minimal satu hari.']);
}

$normalizedItems = [];
foreach ($items as $item) {
    $idKamera = filter_var($item['id_kamera'] ?? null, FILTER_VALIDATE_INT);
    $jumlah = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);
    if (!$idKamera || !$jumlah || $jumlah < 1 || $jumlah > 999) {
        transaksi_json(422, ['success' => false, 'message' => 'Jumlah unit kamera harus berupa bilangan bulat lebih dari nol.']);
    }
    if (isset($normalizedItems[$idKamera])) {
        transaksi_json(422, ['success' => false, 'message' => 'Kamera yang sama tercantum lebih dari satu kali.']);
    }
    $normalizedItems[$idKamera] = $jumlah;
}

try {
    $pdo->beginTransaction();

    // Idempotensi: klik ganda / retry dengan kode transaksi yang sama tidak membuat sewa kedua.
    $existingStmt = $pdo->prepare("SELECT * FROM penyewaan WHERE kode_sewa = ? LIMIT 1");
    $existingStmt->execute([$kodeSewa]);
    $existing = $existingStmt->fetch();
    if ($existing) {
        $sameHeader = (int)$existing['id_pelanggan'] === (int)$idPelanggan
            && $existing['tanggal_sewa'] === $tanggalSewa
            && $existing['tanggal_rencana_kembali'] === $tanggalKembali
            && (float)$existing['uang_jaminan'] === $uangJaminan;
        $detailStmt = $pdo->prepare("SELECT id_kamera, jumlah FROM detail_penyewaan WHERE id_sewa = ?");
        $detailStmt->execute([(int)$existing['id_sewa']]);
        $existingItems = [];
        foreach ($detailStmt->fetchAll() as $row) {
            $existingItems[(int)$row['id_kamera']] = (int)$row['jumlah'];
        }
        ksort($existingItems);
        $requestedItems = $normalizedItems;
        ksort($requestedItems);
        $samePayment = true;
        if ($jumlahBayar > 0) {
            $paymentCheck = $pdo->prepare("
                SELECT COUNT(*) FROM pembayaran
                WHERE id_sewa = ? AND jenis_pembayaran = 'sewa'
                  AND jumlah_bayar = ? AND metode = ? AND status = ?
            ");
            $paymentCheck->execute([(int)$existing['id_sewa'], $jumlahBayar, $metode, $statusPembayaran]);
            $samePayment = (int)$paymentCheck->fetchColumn() > 0;
        }
        if ($sameHeader && $existingItems === $requestedItems && $samePayment) {
            $pdo->commit();
            transaksi_json(200, [
                'success' => true,
                'duplicate' => true,
                'message' => 'Permintaan ini sudah tersimpan sebelumnya. Tidak dibuat transaksi ganda.',
                'data' => [
                    'id_sewa' => (int)$existing['id_sewa'],
                    'kode_sewa' => $existing['kode_sewa'],
                    'total_biaya_sewa' => (float)$existing['total_biaya_sewa'],
                    'uang_jaminan' => (float)$existing['uang_jaminan'],
                    'durasi' => $durasi
                ]
            ]);
        }
        throw new RuntimeException('Kode transaksi ini sudah digunakan untuk data yang berbeda. Silakan reset form dan coba kembali.');
    }

    $customerStmt = $pdo->prepare("SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ? FOR UPDATE");
    $customerStmt->execute([$idPelanggan]);
    if (!$customerStmt->fetch()) {
        throw new RuntimeException('Pelanggan tidak ditemukan. Muat ulang daftar pelanggan.');
    }

    // Gunakan user aktif bila session login tersedia; starter project menyediakan user admin id=1.
    $idUser = 1;
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    if (isset($_SESSION['id_user']) && filter_var($_SESSION['id_user'], FILTER_VALIDATE_INT)) {
        $idUser = (int)$_SESSION['id_user'];
    }
    $userStmt = $pdo->prepare("SELECT id_user FROM users WHERE id_user = ?");
    $userStmt->execute([$idUser]);
    if (!$userStmt->fetch()) {
        throw new RuntimeException('Akun petugas tidak ditemukan pada tabel users.');
    }

    $cameraLock = $pdo->prepare("
        SELECT id_kamera, nama_kamera, harga_sewa_harian, stok_total
        FROM kamera
        WHERE id_kamera = ? AND aktif = 1
        FOR UPDATE
    ");
    $availabilityStmt = $pdo->prepare("
        SELECT COALESCE(SUM(
            GREATEST(dp.jumlah - COALESCE(ret.jumlah_kembali, 0), 0)
        ), 0) AS jumlah_dipakai
        FROM detail_penyewaan dp
        INNER JOIN penyewaan s ON s.id_sewa = dp.id_sewa
        LEFT JOIN (
            SELECT id_detail, SUM(jumlah_kembali) AS jumlah_kembali
            FROM detail_pengembalian
            GROUP BY id_detail
        ) ret ON ret.id_detail = dp.id_detail
        WHERE dp.id_kamera = ?
          AND s.status = 'berlangsung'
          AND s.tanggal_sewa <= ?
          AND s.tanggal_rencana_kembali >= ?
    ");

    $itemsToSave = [];
    $totalBiaya = 0.0;
    foreach ($normalizedItems as $idKamera => $jumlah) {
        // Kunci baris master kamera agar dua transaksi serentak tidak melewati stok.
        $cameraLock->execute([$idKamera]);
        $camera = $cameraLock->fetch();
        if (!$camera) {
            throw new RuntimeException('Salah satu kamera tidak ditemukan atau tidak aktif.');
        }
        $availabilityStmt->execute([$idKamera, $tanggalKembali, $tanggalSewa]);
        $jumlahDipakai = (int)$availabilityStmt->fetchColumn();
        $stokTersedia = max(0, (int)$camera['stok_total'] - $jumlahDipakai);
        if ($jumlah > $stokTersedia) {
            throw new RuntimeException(
                'Stok ' . $camera['nama_kamera'] . ' tidak mencukupi. Tersedia untuk tanggal tersebut: ' . $stokTersedia . ' unit.'
            );
        }
        $harga = (float)$camera['harga_sewa_harian'];
        $subtotal = $harga * $jumlah * $durasi;
        $itemsToSave[] = [
            'id_kamera' => (int)$idKamera,
            'jumlah' => $jumlah,
            'harga' => $harga,
            'subtotal' => $subtotal
        ];
        $totalBiaya += $subtotal;
    }

    if ($jumlahBayar > $totalBiaya) {
        throw new RuntimeException('Jumlah pembayaran sewa tidak boleh melebihi total biaya sewa. Uang jaminan dicatat terpisah.');
    }

    $insertRental = $pdo->prepare("
        INSERT INTO penyewaan
        (kode_sewa, id_pelanggan, id_user, tanggal_sewa, tanggal_rencana_kembali,
         total_biaya_sewa, uang_jaminan, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'berlangsung')
    ");
    $insertRental->execute([
        $kodeSewa, $idPelanggan, $idUser, $tanggalSewa, $tanggalKembali,
        $totalBiaya, $uangJaminan
    ]);
    $idSewa = (int)$pdo->lastInsertId();

    $insertDetail = $pdo->prepare("
        INSERT INTO detail_penyewaan
        (id_sewa, id_kamera, jumlah, harga_sewa, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($itemsToSave as $item) {
        $insertDetail->execute([
            $idSewa, $item['id_kamera'], $item['jumlah'], $item['harga'], $item['subtotal']
        ]);
    }

    // Tabel pembayaran menyimpan nominal pembayaran aktual untuk biaya sewa.
    // Uang jaminan disimpan di penyewaan.uang_jaminan sesuai skema database.
    if ($jumlahBayar > 0) {
        $insertPayment = $pdo->prepare("
            INSERT INTO pembayaran
            (id_sewa, id_user, jumlah_bayar, metode, jenis_pembayaran, status)
            VALUES (?, ?, ?, ?, 'sewa', ?)
        ");
        $insertPayment->execute([$idSewa, $idUser, $jumlahBayar, $metode, $statusPembayaran]);
    }

    $pdo->commit();
    transaksi_json(201, [
        'success' => true,
        'message' => 'Transaksi penyewaan berhasil disimpan.',
        'data' => [
            'id_sewa' => $idSewa,
            'kode_sewa' => $kodeSewa,
            'durasi' => $durasi,
            'total_biaya_sewa' => $totalBiaya,
            'uang_jaminan' => $uangJaminan,
            'jumlah_bayar' => $jumlahBayar,
            'sisa_biaya_sewa' => max(0, $totalBiaya - ($statusPembayaran === 'berhasil' ? $jumlahBayar : 0))
        ]
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('CAMRENT transaction create API: ' . $e->getMessage());
    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Transaksi gagal disimpan. Periksa koneksi database dan struktur tabel.';
    transaksi_json($e instanceof RuntimeException ? 422 : 500, ['success' => false, 'message' => $message]);
}
