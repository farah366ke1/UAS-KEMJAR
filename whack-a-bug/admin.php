<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_role('admin');

// Hapus user (kecuali admin sendiri)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $deleteId = (int)$_POST['delete_user_id'];
        if ($deleteId !== $_SESSION['user_id']) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND role != "admin"');
            $stmt->execute([$deleteId]);
        }
    }
    header('Location: admin.php');
    exit;
}

$users = $pdo->query('SELECT id, username, email, role, created_at FROM users ORDER BY id')->fetchAll();
$totalUsers = $pdo->query("SELECT COUNT(*) c FROM users WHERE role = 'player'")->fetch()['c'];
$totalScores = $pdo->query('SELECT COUNT(*) c FROM scores')->fetch()['c'];
$topScore = $pdo->query(
    'SELECT u.username, s.score FROM scores s JOIN users u ON u.id = s.user_id ORDER BY s.score DESC LIMIT 1'
)->fetch();
$avgScore = $pdo->query('SELECT ROUND(AVG(score),1) a FROM scores')->fetch()['a'];

// Data detail untuk tiap kartu
$playerList = $pdo->query(
    "SELECT u.username, COUNT(s.id) games, COALESCE(MAX(s.score),0) best
     FROM users u LEFT JOIN scores s ON s.user_id = u.id
     WHERE u.role = 'player'
     GROUP BY u.id ORDER BY games DESC LIMIT 10"
)->fetchAll();

$recentGames = $pdo->query(
    'SELECT u.username, s.score, s.bomb_hits, s.created_at
     FROM scores s JOIN users u ON u.id = s.user_id
     ORDER BY s.created_at DESC LIMIT 10'
)->fetchAll();

$avgPerPlayer = $pdo->query(
    "SELECT u.username, ROUND(AVG(s.score),1) avg_score, COUNT(s.id) games
     FROM scores s JOIN users u ON u.id = s.user_id
     GROUP BY u.id ORDER BY avg_score DESC LIMIT 10"
)->fetchAll();

$topScores = $pdo->query(
    'SELECT u.username, s.score, s.created_at
     FROM scores s JOIN users u ON u.id = s.user_id
     ORDER BY s.score DESC LIMIT 5'
)->fetchAll();

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Panel Admin - Whack-a-Bug</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.stat-card { cursor: pointer; }
.stat-card:hover { box-shadow: 0 6px 16px rgba(0,0,0,.15); }
.detail-panel {
    display: none; background: #fff; border-radius: 12px; padding: 14px;
    margin: -4px 0 16px; box-shadow: 0 4px 12px rgba(0,0,0,.08); font-size: .85rem;
}
.detail-panel.show { display: block; }
.detail-panel table { width: 100%; border-collapse: collapse; }
.detail-panel th, .detail-panel td { padding: 6px 8px; border-bottom: 1px solid #f0e3d0; text-align: left; }
</style>
</head>
<body>
<header>
    <h1>🛠️ Panel Admin</h1>
    <div><a href="leaderboard.php">Papan Peringkat</a> | <a href="logout.php">Keluar</a></div>
</header>

<div style="max-width:900px;margin:20px auto;">
    <div class="stat-cards">
        <div class="stat-card" onclick="toggleDetail('detail-users')"><div class="num"><?= (int)$totalUsers ?></div><div class="label">Total Pemain ▾</div></div>
        <div class="stat-card" onclick="toggleDetail('detail-games')"><div class="num"><?= (int)$totalScores ?></div><div class="label">Total Permainan ▾</div></div>
        <div class="stat-card" onclick="toggleDetail('detail-avg')"><div class="num"><?= $avgScore ?? 0 ?></div><div class="label">Rata-rata Skor ▾</div></div>
        <div class="stat-card" onclick="toggleDetail('detail-top')"><div class="num"><?= $topScore['score'] ?? 0 ?></div><div class="label">Skor Tertinggi<?= $topScore ? ' (' . htmlspecialchars($topScore['username']) . ')' : '' ?> ▾</div></div>
    </div>

    <div id="detail-users" class="detail-panel">
        <table>
            <tr><th>Username</th><th>Jumlah Main</th><th>Skor Terbaik</th></tr>
            <?php foreach ($playerList as $p): ?>
            <tr><td><?= htmlspecialchars($p['username']) ?></td><td><?= (int)$p['games'] ?></td><td><?= (int)$p['best'] ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div id="detail-games" class="detail-panel">
        <table>
            <tr><th>Username</th><th>Skor</th><th>Kena Bom</th><th>Waktu</th></tr>
            <?php foreach ($recentGames as $g): ?>
            <tr><td><?= htmlspecialchars($g['username']) ?></td><td><?= (int)$g['score'] ?></td><td><?= (int)$g['bomb_hits'] ?>x</td><td><?= htmlspecialchars($g['created_at']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div id="detail-avg" class="detail-panel">
        <table>
            <tr><th>Username</th><th>Rata-rata Skor</th><th>Jumlah Main</th></tr>
            <?php foreach ($avgPerPlayer as $a): ?>
            <tr><td><?= htmlspecialchars($a['username']) ?></td><td><?= $a['avg_score'] ?></td><td><?= (int)$a['games'] ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div id="detail-top" class="detail-panel">
        <table>
            <tr><th>#</th><th>Username</th><th>Skor</th><th>Waktu</th></tr>
            <?php foreach ($topScores as $i => $t): ?>
            <tr><td><?= $i + 1 ?></td><td><?= htmlspecialchars($t['username']) ?></td><td><?= (int)$t['score'] ?></td><td><?= htmlspecialchars($t['created_at']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <h2>Daftar Pengguna</h2>
    <table class="board-table">
        <tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="role-badge <?= $u['role'] ?>"><?= htmlspecialchars($u['role']) ?></span></td>
            <td><?= htmlspecialchars($u['created_at']) ?></td>
            <td>
                <?php if ($u['role'] !== 'admin'): ?>
                <form method="post" style="margin:0" onsubmit="return confirm('Hapus user ini?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                    <input type="hidden" name="delete_user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn-small">Hapus</button>
                </form>
                <?php else: ?>—<?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<script>
function toggleDetail(id) {
    document.querySelectorAll('.detail-panel').forEach(p => {
        if (p.id !== id) p.classList.remove('show');
    });
    document.getElementById(id).classList.toggle('show');
}
</script>
</body>
</html>
