<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
// Tidak pakai require_login() lagi -> guest boleh main
$token = csrf_token();
$loggedIn = is_logged_in();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Whack-a-Bug</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="game-page">
<header>
    <h1>🐞 Whack-a-Bug</h1>
    <div class="user-info">
        <?php if ($loggedIn): ?>
            Halo, <b><?= htmlspecialchars($_SESSION['username']) ?></b>
            | <a href="leaderboard.php">Papan Peringkat</a>
            <?php if (current_role() === 'admin'): ?> | <a href="admin.php">Panel Admin</a><?php endif; ?>
            | <a href="logout.php">Keluar</a>
        <?php else: ?>
            Main sebagai <b>Tamu</b> (skor tidak disimpan)
            | <a href="login.php">Login</a>
            | <a href="register.php">Daftar</a>
        <?php endif; ?>
    </div>
</header>

<div class="game-wrap">
    <?php if (!$loggedIn): ?>
        <p style="background:#fff3cd;padding:10px;border-radius:8px;font-size:.85rem;">
            ⚠️ Kamu main sebagai tamu. Skor kamu tidak akan masuk papan peringkat.
            <a href="login.php">Login</a> dulu kalau mau skormu tersimpan.
        </p>
    <?php endif; ?>
    <div class="hud">
        <span>⏱️ Waktu: <b id="timer">30</b>s</span>
        <span>🏆 Skor: <b id="score">0</b></span>
    </div>
    <div id="board" class="board"></div>
    <button id="startBtn">Mulai Permainan</button>
    <p id="resultMsg"></p>
    <p style="font-size:.85rem;color:#888">💣 Awas bom! Kalau salah klik bom, skor kamu berkurang.</p>
</div>

<script>
const CSRF_TOKEN = "<?= htmlspecialchars($token) ?>";
</script>
<script src="assets/js/game.js"></script>
</body>
</html>
