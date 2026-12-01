<?php

$host = 'localhost';
$port = '3306';
$dbname = 'camrent';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}

// Dipakai oleh API pelanggan (api/pelanggan/*.php)
if (!function_exists('getDB')) {
    function getDB(): PDO
    {
        global $pdo;
        return $pdo;
    }
}