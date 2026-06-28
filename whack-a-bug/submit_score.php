<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !verify_csrf($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Token tidak valid.']);
    exit;
}

const POINT_PER_HIT    = 10;
const BOMB_PENALTY     = 15;
const GAME_DURATION_MS = 30000;
const MIN_CLICK_GAP_MS = 150;
const MAX_TOLERANCE_MS = 2000;

$clicks = $input['clicks'] ?? [];
$durationMs = (int)($input['duration_ms'] ?? 0);

if (!is_array($clicks)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Format data tidak valid.']);
    exit;
}

if ($durationMs > GAME_DURATION_MS + MAX_TOLERANCE_MS) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Durasi permainan tidak valid.']);
    exit;
}

$validHits = 0;
$bombHits = 0;
$lastTimestamp = -1000;

foreach ($clicks as $click) {
    if (!isset($click['index'], $click['t'], $click['type'])) continue;

    $index = (int)$click['index'];
    $t = (int)$click['t'];
    $type = $click['type'] === 'bomb' ? 'bomb' : 'hit';

    if ($index < 0 || $index > 8) continue;
    if ($t < 0 || $t > GAME_DURATION_MS + MAX_TOLERANCE_MS) continue;
    if ($t - $lastTimestamp < MIN_CLICK_GAP_MS) continue;

    $lastTimestamp = $t;

    if ($type === 'bomb') {
        $bombHits++;
    } else {
        $validHits++;
    }
}

$verifiedScore = max(0, ($validHits * POINT_PER_HIT) - ($bombHits * BOMB_PENALTY));

// Guest (belum login) -> skor dihitung tetap, tapi TIDAK disimpan ke DB
if (!is_logged_in()) {
    echo json_encode([
        'ok' => true,
        'verified_score' => $verifiedScore,
        'valid_clicks' => $validHits,
        'bomb_hits' => $bombHits,
        'saved' => false,
    ]);
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO scores (user_id, score, valid_clicks, bomb_hits, duration_ms) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$_SESSION['user_id'], $verifiedScore, $validHits, $bombHits, $durationMs]);

echo json_encode([
    'ok' => true,
    'verified_score' => $verifiedScore,
    'valid_clicks' => $validHits,
    'bomb_hits' => $bombHits,
    'saved' => true,
]);
