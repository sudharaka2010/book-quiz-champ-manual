<?php

require __DIR__ . '/../backend/profile.php';
require_once __DIR__ . '/../backend/leaderboard.php';

startPlayerSession();

header('Cache-Control: no-store');

if (!isLoggedIn()) {
    header('Location: login.html');
    exit;
}

$name = htmlspecialchars(
    $_SESSION['player_name'],
    ENT_QUOTES,
    'UTF-8'
);
function escapeDashboard(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$replayError = '';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
try {
    require __DIR__ . '/../backend/config.php';
    $player = getPlayerProfile($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
            http_response_code(403);
            exit('Invalid security token. Reload the dashboard.');
        }
        $expectedGame = $_POST['game_id'] ?? '';
        if (($_POST['action'] ?? '') !== 'replay' || !is_string($expectedGame) ||
            !ctype_digit($expectedGame) || (int) $expectedGame < 1) {
            http_response_code(400);
            exit('Invalid replay request.');
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT pg_advisory_xact_lock(7241, :id)');
        $stmt->execute(['id' => $_SESSION['player_id']]);
        try {
            replayPlayerGame($pdo, (int) $expectedGame);
            $pdo->commit();
            unset($_SESSION['quiz'], $_SESSION['banana']);
            header('Location: dashboard.php', true, 303);
            exit;
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            http_response_code(409);
            $replayError = $e->getMessage();
        }
    }
    $name = escapeDashboard($player['name']);
    $game = getPlayerGameState($pdo, (int) $_SESSION['player_id']);
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM banana_rewards WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $bananaPoints = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT difficulty, score, completed_at,
        COALESCE(result_status, CASE WHEN score >= 3 THEN 'passed' ELSE 'not_passed' END) AS result_status,
        TO_CHAR(completed_at, 'DD Mon YYYY') AS completed_date,
        TO_CHAR(completed_at, 'FMHH12:MI AM') AS completed_time
        FROM quiz_results WHERE user_id = :id
        ORDER BY completed_at DESC NULLS LAST, id DESC LIMIT 3");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $progress = $game['progress'];
    $remainingSeconds = $progress ? (int) ceil(quizSecondsLeft($progress)) : 0;
    $stmt = $pdo->prepare("SELECT id, difficulty, bonus_attempts FROM quiz_results
        WHERE user_id = :id AND result_status = 'bonus_pending' ORDER BY completed_at, id LIMIT 1");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $pendingBonus = $stmt->fetch(PDO::FETCH_ASSOC);
    $activeDifficulty = $pendingBonus['difficulty'] ?? $progress['difficulty'] ?? null;
    $achievements = [
        'First Quiz' => count($game['completed']) > 0,
        'First Pass' => $game['passed'] > 0,
        'Perfect Score' => $game['best'] === 4,
        'All Levels' => $game['complete'],
        'No Hints Pass' => $game['no_hints_passes'] > 0
    ];
    $topPlayers = getLeaderboard($pdo, 'overall_points', 3);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(503);
    exit('Dashboard unavailable. Check the database schema and required migration.');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Book Quiz Champ</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <main class="container dashboard-container">
        <header class="dashboard-header">
            <h1 class="game-brand"><img class="game-logo" src="images/book-quiz-logo.png" alt="Book Quiz Champ"></h1>
            <button id="logoutButton" type="button">Logout</button>
        </header>
        <h2 class="visually-hidden">Player Dashboard</h2>

        <section class="dashboard-player" aria-label="Player profile">
            <?php if ($player['profile_image']): ?>
                <img class="profile-avatar" src="../backend/profile.php?action=image" alt="Your profile picture">
            <?php else: ?>
                <div class="profile-avatar default-avatar" role="img" aria-label="Default avatar">&#128100;</div>
            <?php endif; ?>
            <div>
                <h2>Welcome, <?= $name ?>!</h2>
                <p class="profile-summary"><?= escapeDashboard(playerDisplayId((int) $player['id'])) ?> &middot; <a href="profile.php">Edit Profile</a></p>
            </div>
        </section>

        <section class="player-stats" aria-label="Quiz statistics">
            <p><strong><?= count($game['completed']) ?>/3</strong>Completed Difficulties</p>
            <p><strong><?= $game['passed'] ?></strong>Passed Quizzes</p>
            <p><strong><?= $game['best'] === null ? '&#8212;' : $game['best'] . '/4' ?></strong>Best Quiz Score</p>
            <p><strong><?= $game['overall_points'] ?></strong>Overall Points<?= $game['complete'] && !$pendingBonus ? ' (Final)' : '' ?></p>
            <p><strong><?= $bananaPoints ?></strong>Banana Points</p>
        </section>

        <div class="dashboard-columns">
            <div class="dashboard-gameplay">
                <section class="dashboard-panel">
                    <h3>Continue Playing</h3>
                    <?php if ($pendingBonus): ?>
                        <p><?= escapeDashboard(ucfirst($pendingBonus['difficulty'])) ?> · Score 2/4 · Bonus pending</p>
                        <p><?= (int) $pendingBonus['bonus_attempts'] ?> of 3 attempts used</p>
                        <a class="quiz-link quiz-secondary" href="quiz.html?difficulty=<?= escapeDashboard($pendingBonus['difficulty']) ?>&amp;bonus=<?= (int) $pendingBonus['id'] ?>">Resume Bonus Challenge</a>
                    <?php elseif ($game['progress_conflict']): ?>
                        <p role="alert"><?= escapeDashboard($game['conflict_message']) ?></p>
                    <?php elseif ($progress): ?>
                        <p><?= escapeDashboard(ucfirst($progress['difficulty'])) ?> &middot; Question <?= (int) $progress['question_index'] + 1 ?> of 4</p>
                        <p><strong><?= $progress['paused_at'] !== null ? 'Paused' : 'In progress' ?></strong>
                            &middot; <?= sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) ?> remaining</p>
                        <a class="quiz-link quiz-secondary" href="quiz.html?difficulty=<?= escapeDashboard($progress['difficulty']) ?>&amp;resume=1">Resume Quiz</a>
                    <?php else: ?>
                        <p><?= $game['complete'] ? 'All difficulties are completed. View your results or the leaderboard.' : 'No unfinished quiz. Choose a difficulty to start playing.' ?></p>
                    <?php endif; ?>
                </section>
                <section class="dashboard-panel">
                    <div class="quiz-book-heading">
                        <h3>IT Quiz Book</h3>
                        <button type="button" id="howToPlayButton" class="quiz-secondary" aria-haspopup="dialog" aria-controls="howToPlayDialog">How to Play</button>
                    </div>
                    <?php if ($replayError): ?><p class="quiz-feedback error" role="alert"><?= escapeDashboard($replayError) ?></p><?php endif; ?>
                    <?php if ($game['complete'] && !$activeDifficulty): ?>
                        <p class="game-complete-message" role="status">Game Completed!</p>
                    <?php else: ?>
                        <p><?= $activeDifficulty ? 'Finish your current quiz or bonus before starting another difficulty.' : 'Choose a difficulty, then click Start Quiz.' ?></p>
                    <?php endif; ?>
                    <?php if ($activeDifficulty): ?>
                        <p>Active difficulty: <strong><?= escapeDashboard(ucfirst($activeDifficulty)) ?></strong></p>
                    <?php endif; ?>
                    <form id="difficultyForm">
                        <div class="difficulty-options" role="group" aria-label="Quiz difficulty">
                            <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label): ?>
                                <?php
                                    $active = $activeDifficulty === $value;
                                    $completed = in_array($value, $game['completed'], true);
                                    $state = $active ? 'in progress' : ($completed ? 'completed' : ($activeDifficulty ? 'locked' : 'available'));
                                ?>
                                <button type="button" class="quiz-link difficulty-choice<?= $completed ? ' difficulty-completed' : '' ?>" data-difficulty="<?= $value ?>" data-completed="<?= $completed ? 'true' : 'false' ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>" aria-label="<?= $label . ', ' . $state ?>" <?= $activeDifficulty || $completed ? 'disabled' : '' ?>><span class="difficulty-label"><?= $label ?><small><?= $active ? 'In Progress' : ($completed ? 'Completed' : 'Available') ?></small></span><span class="difficulty-icon" aria-hidden="true"><?= $active || $completed ? '&#10003;' : ($activeDifficulty ? '&#128274;' : '') ?></span></button>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$activeDifficulty && !$game['complete']): ?>
                            <div class="difficulty-actions">
                                <button type="button" id="clearDifficulty" class="quiz-secondary" disabled>Clear Selection</button>
                                <button type="submit" id="startQuizButton" disabled>Start Quiz</button>
                            </div>
                            <p id="difficultyStatus" role="status" aria-live="polite"></p>
                        <?php endif; ?>
                    </form>
                    <?php if ($game['complete'] && !$activeDifficulty): ?>
                        <form class="replay-section" method="post" action="dashboard.php">
                            <p><strong>Ready to play again?</strong></p>
                            <p>Your previous results will be saved.</p>
                            <input type="hidden" name="action" value="replay">
                            <input type="hidden" name="csrf" value="<?= escapeDashboard($_SESSION['csrf']) ?>">
                            <input type="hidden" name="game_id" value="<?= $game['game_id'] ?>">
                            <button type="submit" class="quiz-link"><span aria-hidden="true">&#8634;</span> Replay Game</button>
                        </form>
                    <?php endif; ?>
                </section>
                <section class="dashboard-panel">
                    <h3>&#127942; Top 3 Players</h3>
                    <?php if (!$topPlayers): ?>
                        <p>No rankings yet. Complete a game or earn Banana points to join!</p>
                    <?php else: ?>
                        <ol class="leaderboard-preview">
                            <?php foreach ($topPlayers as $index => $leader): ?>
                                <li class="rank-<?= $index + 1 ?>">
                                    <strong class="leaderboard-rank"><?= $index + 1 ?></strong>
                                    <?php leaderboardAvatar($leader); ?>
                                    <div><strong><?= escapeDashboard($leader['name']) ?></strong><small><?= escapeDashboard(playerDisplayId((int) $leader['id'])) ?></small></div>
                                    <strong><?= (int) $leader['overall_points'] ?><small>points</small></strong>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                    <a class="quiz-link" href="leaderboard.php">View Leaderboard</a>
                </section>
            </div>

            <div class="dashboard-overview">
                <section class="dashboard-panel">
                    <h3>Recent Results</h3>
                    <?php if (!$results): ?><p>No completed quizzes yet.</p><?php else: ?>
                        <div class="results-scroll" role="region" aria-label="Recent quiz results" tabindex="0">
                        <table class="results-table">
                            <thead><tr><th scope="col">Level</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Completed</th></tr></thead>
                            <tbody><?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?= escapeDashboard(ucfirst($result['difficulty'])) ?></td>
                                    <td><?= (int) $result['score'] ?>/4</td>
                                    <td><span class="result-status <?= in_array($result['result_status'], ['passed', 'bonus_passed'], true) ? 'passed' : 'not-passed' ?>"><?= escapeDashboard(['passed' => '✓ Passed', 'bonus_passed' => '✓ Bonus Passed', 'bonus_pending' => 'Bonus Pending', 'not_passed' => '✗ Not Passed'][$result['result_status']]) ?></span></td>
                                    <td><?php if ($result['completed_at'] !== null): ?><time datetime="<?= escapeDashboard(str_replace(' ', 'T', $result['completed_at'])) ?>"><?= escapeDashboard($result['completed_date']) ?><br><?= escapeDashboard($result['completed_time']) ?></time><?php else: ?>Not recorded<?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table>
                        </div>
                        <p class="results-note">View All Results shows your saved results grouped by game, including legacy attempts.</p>
                    <?php endif; ?>
                    <a class="quiz-link results-history-link" href="results.php">View All Results</a>
                </section>
                <section class="dashboard-panel">
                    <h3>Achievements</h3>
                    <div class="achievement-list">
                        <?php foreach ($achievements as $label => $earned): ?>
                            <span class="achievement <?= $earned ? 'earned' : '' ?>"><?= $earned ? '&#10003; ' : '' ?><?= escapeDashboard($label) ?><?= $earned ? '' : ' (locked)' ?></span>
                        <?php endforeach; ?>
                    </div>
                </section>

            </div>
        </div>
        <p id="message" role="status" aria-live="polite"></p>
    </main>

    <dialog id="howToPlayDialog" class="how-to-play-dialog" aria-labelledby="howToPlayTitle">
        <h2 id="howToPlayTitle">How to Play</h2>
        <ol>
            <li>Choose any available difficulty: Easy, Medium or Hard. Click <strong>Start Quiz</strong> when ready.</li>
            <li>Answer four IT questions. All four share one two-minute timer. Each correct answer earns one quiz point; unanswered questions score zero when time runs out.</li>
            <li>Score 3/4 or 4/4 to pass normally. A score of 2/4 unlocks a <strong>Banana Bonus Challenge</strong> with up to three attempts.</li>
            <li>Solve the bonus to earn Bonus Passed. Your score stays 2/4; the bonus does not award Banana points.</li>
            <li>Each difficulty has one normal Banana hint opportunity. Opening <strong>Get Hint</strong> records Hint Used and removes the no-hints reward. Solve its puzzle during the selected question to record Hint Unlocked and earn 10 Banana points. The timer keeps running; each wrong puzzle answer deducts 10 seconds.</li>
            <li>Click <strong>Pause Quiz</strong> or <strong>Back to Dashboard</strong> to pause and save your progress. Use Resume Quiz to continue.</li>
            <li>Play Easy, Medium and Hard once per game, in any order. Passed, Bonus Passed and Not Passed complete a difficulty; a pending bonus must be resolved first.</li>
            <li>Normal passes earn 10/15/20 overall points for Easy/Medium/Hard. A perfect score adds 5, and a normal pass without hints adds 5. Bonus passes earn 5/8/10. Banana points are separate.</li>
            <li>After all three difficulties are completed, click <strong>Replay Game</strong> to unlock a fresh game. Previous results stay saved. The leaderboard uses your highest-scoring completed game.</li>
            <li>Review Recent Results, <strong>View All Results</strong> and the leaderboard from your Dashboard.</li>
        </ol>
        <button type="button" id="closeHowToPlay">Close</button>
    </dialog>

    <script src="js/auth.js"></script>
    <script>
        const howToPlayDialog = document.getElementById('howToPlayDialog');
        document.getElementById('howToPlayButton').addEventListener('click', () => howToPlayDialog.showModal());
        document.getElementById('closeHowToPlay').addEventListener('click', () => howToPlayDialog.close());

        const difficultyForm = document.getElementById('difficultyForm');
        const difficultyChoices = difficultyForm.querySelectorAll('[data-difficulty]');
        const startQuizButton = document.getElementById('startQuizButton');
        const clearDifficulty = document.getElementById('clearDifficulty');
        const difficultyStatus = document.getElementById('difficultyStatus');
        let selectedDifficulty = '';
        let startingQuiz = false;

        function updateDifficultyControls() {
            difficultyChoices.forEach(button => {
                const selected = button.dataset.difficulty === selectedDifficulty;
                const completed = button.dataset.completed === 'true';
                const locked = Boolean(selectedDifficulty) && !selected;
                const label = button.dataset.difficulty[0].toUpperCase() + button.dataset.difficulty.slice(1);
                button.querySelector('.difficulty-label small').textContent = completed ? 'Completed' : selected ? 'Selected' : 'Available';
                button.setAttribute('aria-pressed', String(selected));
                button.setAttribute('aria-label', label + (completed ? ', completed' : selected ? ', selected' : locked ? ', locked' : ', available'));
                button.querySelector('.difficulty-icon').textContent = completed || selected ? '\u2713' : locked ? '\uD83D\uDD12' : '';
                button.disabled = startingQuiz || completed || locked;
            });
            startQuizButton.disabled = startingQuiz || !selectedDifficulty;
            clearDifficulty.disabled = startingQuiz || !selectedDifficulty;
        }

        if (startQuizButton) {
            difficultyChoices.forEach(button => button.addEventListener('click', () => {
                if (startingQuiz || button.disabled || selectedDifficulty) return;
                selectedDifficulty = button.dataset.difficulty;
                difficultyStatus.textContent = '';
                updateDifficultyControls();
            }));
            clearDifficulty.addEventListener('click', () => {
                if (startingQuiz) return;
                selectedDifficulty = '';
                difficultyStatus.textContent = '';
                updateDifficultyControls();
            });
            difficultyForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (startingQuiz || !selectedDifficulty) return;
                startingQuiz = true;
                updateDifficultyControls();
                difficultyStatus.textContent = 'Starting quiz...';
                try {
                    const token = await getCsrfToken();
                    const response = await fetch('../backend/quiz.php?action=start', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                        body: JSON.stringify({ difficulty: selectedDifficulty })
                    });
                    const result = await response.json();
                    if (response.status === 401) {
                        window.location.href = 'login.html';
                        return;
                    }
                    if (response.status === 409) {
                        window.location.reload();
                        return;
                    }
                    if (!response.ok) throw new Error(result.message || 'Could not start the quiz. Please try again.');
                    window.location.href = 'quiz.html?difficulty=' + result.question.difficulty + '&resume=1';
                } catch (error) {
                    difficultyStatus.textContent = error instanceof TypeError || error instanceof SyntaxError
                        ? 'Could not confirm the quiz start. Refresh the Dashboard and try again.'
                        : error.message || 'Could not start the quiz. Please try again.';
                    startingQuiz = false;
                    updateDifficultyControls();
                }
            });
        }
        // Refresh restored dashboard pages so saved progress remains authoritative.
        window.addEventListener('pageshow', event => {
            if (event.persisted) window.location.reload();
        });
    </script>
</body>

</html>
