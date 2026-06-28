<?php
// includes/auth.php
// Session management + RBAC helper

// --- Session Hardening ---
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,    // cookie tidak bisa diakses via JS -> mitigasi XSS session theft
    'samesite' => 'Lax',   // mitigasi CSRF
    'secure' => isset($_SERVER['HTTPS']), // cookie hanya dikirim lewat HTTPS jika tersedia
]);
session_start();

// Regenerasi session ID secara periodik untuk mencegah session fixation
if (!isset($_SESSION['last_regen'])) {
    $_SESSION['last_regen'] = time();
} elseif (time() - $_SESSION['last_regen'] > 300) {
    session_regenerate_id(true);
    $_SESSION['last_regen'] = time();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_role(): ?string {
    return $_SESSION['role'] ?? null;
}

// Wajib login, kalau tidak redirect ke login
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// RBAC: hanya role tertentu yang boleh akses
function require_role(string $role): void {
    require_login();
    if (current_role() !== $role) {
        http_response_code(403);
        die('Akses ditolak: kamu tidak memiliki izin untuk halaman ini.');
    }
}

// CSRF token helper
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
