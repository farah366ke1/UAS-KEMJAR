<?php
// includes/config.php
// Konfigurasi koneksi database menggunakan PDO (prepared statements -> aman dari SQL Injection)

$DB_HOST = 'localhost';
$DB_NAME = 'whack_a_bug';
$DB_USER = 'root';
$DB_PASS = ''; // sesuaikan dengan password MySQL kamu

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // pakai prepared statement asli, bukan emulasi
        ]
    );
} catch (PDOException $e) {
    // Jangan tampilkan detail error DB ke user (mencegah information leakage)
    error_log('DB Connection Error: ' . $e->getMessage());
    die('Terjadi kesalahan pada server. Coba lagi nanti.');
}
