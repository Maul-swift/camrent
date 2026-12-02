
<?php

// =====================================================
// KONFIGURASI APLIKASI CAMRENT
// =====================================================

// ID pengguna sementara untuk pencatatan pengembalian.
// Pastikan ID ini tersedia di tabel users.
if (!defined('DEFAULT_USER_ID')) {
    define('DEFAULT_USER_ID', 1);
}

// TRUE jika stok kamera dikurangi saat transaksi penyewaan.
// FALSE jika stok tidak dikurangi saat penyewaan.
if (!defined('STOK_BERKURANG_SAAT_SEWA')) {
    define('STOK_BERKURANG_SAAT_SEWA', true);
}

// =====================================================
// FORMAT RESPONS JSON
// =====================================================

if (!function_exists('json_response')) {
    function json_response(
        bool $success,
        string $message,
        mixed $data = null,
        int $status = 200,
        array $errors = []
    ): void {
        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        $response = [
            'success' => $success,
            'message' => $message,
            'data' => $data
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        echo json_encode(
            $response,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        exit;
    }
}

// =====================================================
// VALIDASI FORMAT TANGGAL YYYY-MM-DD
// =====================================================

if (!function_exists('parse_date_ymd')) {
    function parse_date_ymd($value): ?DateTimeImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false ||
            ($errors !== false &&
                ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
            $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date;
    }
}
