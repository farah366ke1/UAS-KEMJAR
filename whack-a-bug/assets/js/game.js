const BOARD_SIZE = 9;
const GAME_DURATION = 30;
const POINT_PER_HIT = 10;
const BOMB_PENALTY = 15;
const SPAWN_INTERVAL = 1500;   // muncul tiap 1.5 detik (lebih santai)
const CREATURE_LIFETIME = 1300; // hidup 1.3 detik sebelum hilang sendiri

// Variasi makhluk: serangga biasa (poin) dan bom (penalti)
const CREATURES = ['🐛', '🪲', '🦗', '👾', '🐜'];
const BOMB = '💣';
const BOMB_CHANCE = 0.2; // 20% kemunculan adalah bom

let score = 0;
let timeLeft = GAME_DURATION;
let bugInterval, countdownInterval;
let activeIndex = -1;
let activeIsBomb = false;
let gameStartTime = null;
let clickLog = []; // {index, t, type: 'hit'|'bomb'}

const board = document.getElementById('board');
const scoreEl = document.getElementById('score');
const timerEl = document.getElementById('timer');
const startBtn = document.getElementById('startBtn');
const resultMsg = document.getElementById('resultMsg');

for (let i = 0; i < BOARD_SIZE; i++) {
    const hole = document.createElement('div');
    hole.classList.add('hole');
    hole.dataset.index = i;
    hole.innerHTML = '<div class="creature"></div>';
    hole.addEventListener('click', () => handleClick(i));
    board.appendChild(hole);
}

function handleClick(index) {
    if (!gameStartTime) return;
    if (index !== activeIndex) return;

    const hole = board.children[index];

    if (activeIsBomb) {
        score = Math.max(0, score - BOMB_PENALTY);
        hole.classList.add('boom');
        setTimeout(() => hole.classList.remove('boom'), 300);
        clickLog.push({ index, t: Date.now() - gameStartTime, type: 'bomb' });
    } else {
        score += POINT_PER_HIT;
        clickLog.push({ index, t: Date.now() - gameStartTime, type: 'hit' });
    }

    scoreEl.textContent = score;
    hideCreature();
}

function showCreature() {
    hideCreature();
    activeIndex = Math.floor(Math.random() * BOARD_SIZE);
    activeIsBomb = Math.random() < BOMB_CHANCE;

    const hole = board.children[activeIndex];
    const emoji = activeIsBomb ? BOMB : CREATURES[Math.floor(Math.random() * CREATURES.length)];
    hole.querySelector('.creature').textContent = emoji;
    hole.classList.add('active');

    setTimeout(() => {
        if (board.children[activeIndex] && board.children[activeIndex].classList.contains('active')) {
            hideCreature();
        }
    }, CREATURE_LIFETIME);
}

function hideCreature() {
    if (activeIndex >= 0) {
        board.children[activeIndex].classList.remove('active');
    }
    activeIndex = -1;
    activeIsBomb = false;
}

function startGame() {
    score = 0;
    timeLeft = GAME_DURATION;
    clickLog = [];
    scoreEl.textContent = 0;
    timerEl.textContent = timeLeft;
    resultMsg.textContent = '';
    startBtn.disabled = true;
    gameStartTime = Date.now();

    bugInterval = setInterval(showCreature, SPAWN_INTERVAL);
    showCreature();

    countdownInterval = setInterval(() => {
        timeLeft--;
        timerEl.textContent = timeLeft;
        if (timeLeft <= 0) endGame();
    }, 1000);
}

function endGame() {
    clearInterval(bugInterval);
    clearInterval(countdownInterval);
    hideCreature();
    startBtn.disabled = false;
    const totalDuration = Date.now() - gameStartTime;
    gameStartTime = null;

    submitScore(score, clickLog, totalDuration);
}

async function submitScore(clientScore, clicks, durationMs) {
    resultMsg.textContent = 'Mengirim skor...';
    try {
        const res = await fetch('submit_score.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: CSRF_TOKEN,
                client_score: clientScore,
                clicks: clicks,
                duration_ms: durationMs
            })
        });
        const data = await res.json();
        if (data.ok) {
            const savedText = data.saved === false
                ? ' (tamu — tidak disimpan, login untuk masuk papan peringkat)'
                : ' (tervalidasi server)';
            resultMsg.textContent = `Skor: ${data.verified_score} poin${savedText}. Kena bom: ${data.bomb_hits}x`;
        } else {
            resultMsg.textContent = 'Gagal menyimpan skor: ' + data.message;
        }
    } catch (e) {
        resultMsg.textContent = 'Terjadi kesalahan koneksi.';
    }
}

startBtn.addEventListener('click', startGame);
