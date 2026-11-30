<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_response(false, 'Metode request tidak diizinkan.', null, 405);
}

const KONDISI_MAP = [
    'baik'                  => ['enum' => 'baik',  'label' => 'Baik / tidak ada kerusakan'],
    'rusak_ringan'          => ['enum' => 'rusak', 'label' => 'Rusak ringan'],
    'rusak_berat'           => ['enum' => 'rusak', 'label' => 'Rusak berat'],
    'tidak_dapat_digunakan' => ['enum' => 'rusak', 'label' => 'Tidak dapat digunakan'],
];

const DENDA_MAKS = 9999999999.99; 

// ---------------------------------------------------------------- input
$input = [];
$raw   = file_get_contents('php://input');
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        json_response(false, 'Body JSON tidak valid.', null, 400);
    }
} else {
    $input = $_POST;
}

$errors = [];

$idSewa = filter_var($input['id_sewa'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idSewa === false || $idSewa === null) {
    $errors['id_sewa'] = 'Transaksi wajib dipilih.';
}

$tanggalKembali = parse_date_ymd($input['tanggal_kembali'] ?? null);
if ($tanggalKembali === null) {
    $errors['tanggal_kembali'] = 'Tanggal kembali wajib diisi dengan format yang benar.';
} elseif ($tanggalKembali > new DateTimeImmutable('today')) {
    $errors['tanggal_kembali'] = 'Tanggal kembali tidak boleh melebihi hari ini.';
}

$kondisiKey = $input['kondisi'] ?? null;
if (!is_string($kondisiKey) || !isset(KONDISI_MAP[$kondisiKey])) {
    $errors['kondisi'] = 'Kondisi kamera wajib dipilih.';
}

$denda = 0.0;
$rawDenda = $input['denda'] ?? 0;
if ($rawDenda === '' || $rawDenda === null) {
    $rawDenda = 0;
}
if (!is_numeric($rawDenda)) {
    $errors['denda'] = 'Denda harus berupa angka.';
} else {
    $denda = round((float) $rawDenda, 2);
    if ($denda < 0) {
        $errors['denda'] = 'Denda tidak boleh negatif.';
    } elseif ($denda > DENDA_MAKS) {
        $errors['denda'] = 'Nominal denda terlalu besar.';
    }
}

$catatan = $input['catatan'] ?? '';
if (!is_string($catatan)) {
    $errors['catatan'] = 'Catatan tidak valid.';
    $catatan = '';
}
$catatan = trim($catatan);
if (mb_strlen($catatan) > 1000) {
    $errors['catatan'] = 'Catatan maksimal 1000 karakter.';
}

if ($errors) {
    json_response(false, 'Data pengembalian belum valid.', null, 422, $errors);
}

$kondisi    = KONDISI_MAP[$kondisiKey];
$rusak      = $kondisi['enum'] !== 'baik';
$catatanDb  = $rusak
    ? '[' . $kondisi['label'] . ']' . ($catatan !== '' ? ' ' . $catatan : '')
    : ($catatan !== '' ? $catatan : null);

$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT id_sewa, kode_sewa, tanggal_sewa, tanggal_rencana_kembali, status
           FROM penyewaan
          WHERE id_sewa = :id
            FOR UPDATE'
    );
    $stmt->execute([':id' => $idSewa]);
    $sewa = $stmt->fetch();

    if (!$sewa) {
        $pdo->rollBack();
        json_response(false, 'Transaksi tidak ditemukan.', null, 404);
    }

    if ($sewa['status'] !== 'berlangsung') {
        $pdo->rollBack();
        json_response(false, 'Transaksi ' . $sewa['kode_sewa'] . ' sudah berstatus ' . $sewa['status'] . ' dan tidak dapat dikembalikan.', null, 409);
    }

    $stmt = $pdo->prepare('SELECT 1 FROM pengembalian WHERE id_sewa = :id');
    $stmt->execute([':id' => $idSewa]);
    if ($stmt->fetchColumn()) {
        $pdo->rollBack();
        json_response(false, 'Transaksi ' . $sewa['kode_sewa'] . ' sudah pernah dikembalikan.', null, 409);
    }

    $tanggalSewa = new DateTimeImmutable($sewa['tanggal_sewa']);
    if ($tanggalKembali < $tanggalSewa) {
        $pdo->rollBack();
        json_response(false, 'Data pengembalian belum valid.', null, 422, [
            'tanggal_kembali' => 'Tanggal kembali tidak boleh sebelum tanggal sewa (' . $tanggalSewa->format('d/m/Y') . ').',
        ]);
    }

    $stmt = $pdo->prepare(
        'SELECT id_detail, id_kamera, jumlah
           FROM detail_penyewaan
          WHERE id_sewa = :id
          ORDER BY id_detail'
    );
    $stmt->execute([':id' => $idSewa]);
    $detail = $stmt->fetchAll();

    if (!$detail) {
        $pdo->rollBack();
        json_response(false, 'Transaksi tidak memiliki item kamera.', null, 409);
    }

    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE id_user = :id');
    $stmt->execute([':id' => DEFAULT_USER_ID]);
    if (!$stmt->fetchColumn()) {
        $pdo->rollBack();
        error_log('[pengembalian/create] users.id_user=' . DEFAULT_USER_ID . ' tidak ditemukan');
        json_response(false, 'Akun pencatat tidak ditemukan.', null, 500);
    }
 
    $stmt = $pdo->prepare(
        'INSERT INTO pengembalian (id_sewa, id_user, tanggal_aktual, denda, catatan)
         VALUES (:sewa, :user, :tgl, :denda, :catatan)'
    );
    $stmt->execute([
        ':sewa'    => $idSewa,
        ':user'    => DEFAULT_USER_ID,
        ':tgl'     => $tanggalKembali->format('Y-m-d'),
        ':denda'   => $denda,
        ':catatan' => $catatanDb,
    ]);
    $idPengembalian = (int) $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare(
        'INSERT INTO detail_pengembalian (id_pengembalian, id_detail, jumlah_kembali, kondisi_kembali, catatan_kondisi)
         VALUES (:pgb, :detail, :jumlah, :kondisi, :catatan)'
    );
    foreach ($detail as $d) {
        $stmtDetail->execute([
            ':pgb'     => $idPengembalian,
            ':detail'  => $d['id_detail'],
            ':jumlah'  => $d['jumlah'],
            ':kondisi' => $kondisi['enum'],
            ':catatan' => $catatanDb,
        ]);
    }

    $stmt = $pdo->prepare("UPDATE penyewaan SET status = 'selesai' WHERE id_sewa = :id AND status = 'berlangsung'");
    $stmt->execute([':id' => $idSewa]);
    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(false, 'Transaksi sudah diproses oleh pengguna lain.', null, 409);
    }

    $stokDitambah = [];
    foreach ($detail as $d) {
        if (STOK_BERKURANG_SAAT_SEWA && !$rusak) {
            $stmt = $pdo->prepare('UPDATE kamera SET stok_total = stok_total + :j WHERE id_kamera = :k');
            $stmt->execute([':j' => $d['jumlah'], ':k' => $d['id_kamera']]);
            $stokDitambah[] = ['id_kamera' => (int) $d['id_kamera'], 'jumlah' => (int) $d['jumlah']];
        }

        if ($rusak) {
            $stmt = $pdo->prepare('UPDATE kamera SET kondisi = :kondisi WHERE id_kamera = :k');
            $stmt->execute([':kondisi' => $kondisi['label'], ':k' => $d['id_kamera']]);
        }
    }

    $pdo->commit();

    $terlambat = $tanggalKembali > new DateTimeImmutable($sewa['tanggal_rencana_kembali'])
        ? (int) (new DateTimeImmutable($sewa['tanggal_rencana_kembali']))->diff($tanggalKembali)->days
        : 0;

    json_response(true, 'Pengembalian ' . $sewa['kode_sewa'] . ' berhasil disimpan.', [
        'id_pengembalian' => $idPengembalian,
        'id_sewa'         => (int) $idSewa,
        'kode_sewa'       => $sewa['kode_sewa'],
        'tanggal_aktual'  => $tanggalKembali->format('Y-m-d'),
        'hari_terlambat'  => $terlambat,
        'denda'           => $denda,
        'kondisi'         => $kondisi['label'],
        'stok_ditambah'   => $stokDitambah,
    ], 201);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {
        json_response(false, 'Transaksi ini sudah pernah dikembalikan.', null, 409);
    }

    error_log('[pengembalian/create] ' . $e->getMessage());
    json_response(false, 'Terjadi kesalahan pada server saat menyimpan pengembalian.', null, 500);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[pengembalian/create] ' . $e->getMessage());
    json_response(false, 'Terjadi kesalahan pada server saat menyimpan pengembalian.', null, 500);
}
