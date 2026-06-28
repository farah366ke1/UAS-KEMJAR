<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';

if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['lockout_until'])) $_SESSION['lockout_until'] = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (time() < $_SESSION['lockout_until']) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi nanti.';
    } elseif (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token tidak valid, silakan ulangi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT id, password_hash, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        $hashToCheck = $user['password_hash'] ?? '$2y$12$invalidsaltinvalidsaltinvalidsa12345678901234567890ab';
        $valid = password_verify($password, $hashToCheck);

        if ($user && $valid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_attempts'] = 0;
            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'game.php'));
            exit;
        } else {
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['lockout_until'] = time() + 300;
            }
            $error = 'Username atau password salah.';
        }
    }
}
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login - Whack-a-Bug</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-box">
    <h1>🐞 Whack-a-Bug</h1>
    <h2>Masuk ke Akunmu</h2>
    <?php if (isset($_GET['registered'])): ?><p class="success">Registrasi berhasil, silakan login.</p><?php endif; ?>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
        <label>Username</label>
        <input type="text" name="username" required maxlength="20">
        <label>Password</label>
        <div class="password-wrap">
            <input type="password" name="password" id="loginpw" required>
            <span class="toggle-eye" onclick="togglePw('loginpw', this)">👁️</span>
        </div>
        <button type="submit">Masuk</button>
    </form>
    <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
</div>
<script>
function togglePw(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') { input.type = 'text'; icon.textContent = '🙈'; }
    else { input.type = 'password'; icon.textContent = '👁️'; }
}
</script>
</body>
</html>