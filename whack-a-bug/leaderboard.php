<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_login();

$stmt = $pdo->query(
    'SELECT u.username, s.score, s.bomb_hits, s.created_at
     FROM scores s JOIN users u ON u.id = s.user_id
     ORDER BY s.score DESC, s.created_at ASC
     LIMIT 20'
);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Papan Peringkat - Whack-a-Bug</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header>
    <h1>🏆 Papan Peringkat</h1>
    <a href="game.php">&laquo; Kembali ke Permainan</a>
</header>
<table class="board-table" style="width:80%;margin:24px auto;">
    <tr><th>#</th><th>Username</th><th>Skor</th><th>Kena Bom</th><th>Waktu</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= htmlspecialchars($r['username']) ?></td>
        <td><?= (int)$r['score'] ?></td>
        <td><?= (int)$r['bomb_hits'] ?>x</td>
        <td><?= htmlspecialchars($r['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
</body>
</html>