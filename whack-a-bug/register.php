<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token tidak valid, silakan ulangi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $error = 'Username harus 3-20 karakter, huruf/angka/underscore saja.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif ($password !== $password2) {
            $error = 'Konfirmasi password tidak cocok.';
        } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
            $error = 'Password minimal 8 karakter dan harus ada huruf serta angka.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'Username atau email sudah digunakan.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$username, $email, $hash, 'player']);
                header('Location: login.php?registered=1');
                exit;
            }
        }
    }
}
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar - Whack-a-Bug</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-box">
    <h1>🐞 Whack-a-Bug</h1>
    <h2>Buat Akun Baru</h2>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">

        <label>Username</label>
        <input type="text" name="username" required maxlength="20" placeholder="contoh: budi123">

        <label>Email</label>
        <input type="email" name="email" required placeholder="contoh: budi@email.com">

        <label>Password</label>
        <div class="password-wrap">
            <input type="password" name="password" id="password" required minlength="8">
            <span class="toggle-eye" onclick="togglePw('password', this)">👁️</span>
        </div>

        <label>Konfirmasi Password</label>
        <div class="password-wrap">
            <input type="password" name="password2" id="password2" required minlength="8">
            <span class="toggle-eye" onclick="togglePw('password2', this)">👁️</span>
        </div>

        <p class="hint">Minimal 8 karakter, kombinasi huruf & angka.</p>

        <button type="submit">Daftar Sekarang</button>
    </form>
    <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
</div>

<script>
function togglePw(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = '🙈';
    } else {
        input.type = 'password';
        icon.textContent = '👁️';
    }
}
</script>
</body>
</html>