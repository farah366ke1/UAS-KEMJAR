<?php
require_once 'includes/config.php';

// === CATATAN KEAMANAN ===
// File ini sengaja TIDAK langsung dihapus karena dipakai tiap anggota tim
// untuk membuat akun admin pertama kali di hosting masing-masing (misal
// InfinityFree yang aksesnya terbatas). Supaya tetap aman:
// 1. WAJIB ganti $SEED_SECRET di bawah jadi kode rahasia sendiri.
// 2. Akses lewat: seed_admin.php?key=KODE_RAHASIA_KAMU
// 3. Script ini idempotent: kalau username 'admin' sudah ada, tidak dibuat ulang.
// 4. Setelah semua anggota selesai setup, sebaiknya tetap dihapus atau
//    ganti $SEED_SECRET supaya tidak bisa dipakai orang lain lagi.

$SEED_SECRET = 'GANTI_INI_DENGAN_KODE_RAHASIA_KAMU'; // <-- WAJIB diganti dulu!

if ($SEED_SECRET === 'GANTI_INI_DENGAN_KODE_RAHASIA_KAMU' || ($_GET['key'] ?? '') !== $SEED_SECRET) {
    http_response_code(403);
    die('Akses ditolak. Ganti SEED_SECRET dulu, lalu akses dengan ?key=KODE_RAHASIA_KAMU');
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
$stmt->execute(['admin']);
if ($stmt->fetch()) {
    die('Akun admin sudah ada, tidak dibuat ulang. Kalau lupa password, reset manual lewat phpMyAdmin / database hosting.');
}

$hash = password_hash('Admin#12345', PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
$stmt->execute(['admin', 'admin@whackabug.local', $hash, 'admin']);

echo 'Admin berhasil dibuat. Username: admin / Password: Admin#12345 — SEGERA login dan ganti password. Setelah semua anggota tim selesai setup, sebaiknya hapus file ini atau ganti SEED_SECRET.';
