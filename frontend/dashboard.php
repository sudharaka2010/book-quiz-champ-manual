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
try {
    require __DIR__ . '/../backend/config.php';
    $player = getPlayerProfile($pdo);
    $name = escapeDashboard($player['name']);
    $stmt = $pdo->prepare('SELECT COUNT(*) AS completed,
        COUNT(*) FILTER (WHERE score >= 3 OR result_status = \'bonus_passed\') AS passed,
        COALESCE(MAX(score), 0) AS best,
        COUNT(DISTINCT difficulty) FILTER (WHERE score >= 3 OR result_status = \'bonus_passed\') AS passed_levels,
        COUNT(*) FILTER (WHERE score >= 3 AND hint_used IS FALSE) AS no_hints_passes,
        COUNT(*) FILTER (WHERE difficulty = \'easy\' AND (score >= 3 OR result_status = \'bonus_passed\')) AS easy_passed,
        COUNT(*) FILTER (WHERE difficulty = \'medium\' AND (score >= 3 OR result_status = \'bonus_passed\')) AS medium_passed,
        COUNT(*) FILTER (WHERE difficulty = \'hard\' AND (score >= 3 OR result_status = \'bonus_passed\')) AS hard_passed,
        COUNT(*) FILTER (WHERE difficulty = \'easy\') AS easy_completed,
        COUNT(*) FILTER (WHERE difficulty = \'medium\') AS medium_completed,
        COUNT(*) FILTER (WHERE difficulty = \'hard\') AS hard_completed
        FROM quiz_results WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $round = getQuizRoundState($pdo, (int) $_SESSION['player_id']);
    $passedRounds = $round['passed_rounds'];
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM banana_rewards WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $bananaPoints = (int) $stmt->fetchColumn();
    // The nth completion of each difficulty fills that difficulty in round n.
    // Format the stored wall-clock timestamp without applying PHP's timezone.
    $stmt = $pdo->prepare('SELECT difficulty, score, completed_at,
        COALESCE(result_status, CASE WHEN score >= 3 THEN \'passed\' ELSE \'not_passed\' END) AS result_status,
        round_no,
        TO_CHAR(completed_at, \'DD Mon YYYY\') AS completed_date,
        TO_CHAR(completed_at, \'FMHH12:MI AM\') AS completed_time
        FROM (' . quizRoundResultsSql(true) . ') AS round_results
        ORDER BY completed_at DESC NULLS LAST, id DESC LIMIT 3');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT difficulty, question_index, deadline, paused_at FROM quiz_progress WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
    $remainingSeconds = $progress ? (int) ceil(quizSecondsLeft($progress)) : 0;
    $stmt = $pdo->prepare("SELECT id, difficulty, bonus_attempts FROM quiz_results
        WHERE user_id = :id AND result_status = 'bonus_pending' ORDER BY completed_at, id LIMIT 1");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $pendingBonus = $stmt->fetch(PDO::FETCH_ASSOC);
    $activeDifficulty = $progress['difficulty'] ?? $pendingBonus['difficulty'] ?? null;
    $achievements = [
        'First Quiz' => $stats['completed'] > 0,
        'First Pass' => $stats['passed'] > 0,
        'Perfect Score' => $stats['best'] == 4,
        'All Levels' => $stats['passed_levels'] == 3,
        'No Hints Pass' => $stats['no_hints_passes'] > 0
    ];
    $topPlayers = getLeaderboard($pdo, 'overall_points', 3);
} catch (Throwable $e) {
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
            <p><strong><?= (int) $stats['completed'] ?></strong>Completed</p>
            <p><strong><?= (int) $stats['passed'] ?></strong>Passed</p>
            <p><strong><?= $stats['completed'] ? (int) $stats['best'] . '/4' : '&#8212;' ?></strong>Best Score</p>
            <p><strong><?= $bananaPoints ?></strong>Banana Points</p>
        </section>

        <div class="dashboard-columns">
            <div class="dashboard-gameplay">
                <section class="dashboard-panel">
                    <h3>Continue Playing</h3>
                    <?php if ($progress): ?>
                        <p><?= escapeDashboard(ucfirst($progress['difficulty'])) ?> &middot; Question <?= (int) $progress['question_index'] + 1 ?> of 4</p>
                        <p><strong><?= $progress['paused_at'] !== null ? 'Paused' : 'In progress' ?></strong>
                            &middot; <?= sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) ?> remaining</p>
                        <a class="quiz-link quiz-secondary" href="quiz.html?difficulty=<?= escapeDashboard($progress['difficulty']) ?>&amp;resume=1">Resume Quiz</a>
                    <?php elseif ($pendingBonus): ?>
                        <p><?= escapeDashboard(ucfirst($pendingBonus['difficulty'])) ?> · Score 2/4 · Bonus pending</p>
                        <p><?= (int) $pendingBonus['bonus_attempts'] ?> of 3 attempts used</p>
                        <a class="quiz-link quiz-secondary" href="quiz.html?difficulty=<?= escapeDashboard($pendingBonus['difficulty']) ?>&amp;bonus=<?= (int) $pendingBonus['id'] ?>">Resume Bonus Challenge</a>
                    <?php else: ?>
                        <p>No unfinished quiz. Choose a difficulty to start playing.</p>
                    <?php endif; ?>
                </section>
                <section class="dashboard-panel">
                    <div class="quiz-book-heading">
                        <h3>IT Quiz Book</h3>
                        <button type="button" id="howToPlayButton" class="quiz-secondary" aria-haspopup="dialog" aria-controls="howToPlayDialog">How to Play</button>
                    </div>
                    <p>Current Round <strong><?= $round['current'] ?></strong> &middot; <?= count($round['completed']) ?>/3 Completed</p>
                    <?php if ($round['complete']): ?>
                        <p class="round-complete-message" role="status">Round <?= $round['current'] ?> completed! Start the next round when you're ready.</p>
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
                                    $completed = in_array($value, $round['completed'], true);
                                    $state = $active ? 'active quiz' : ($completed ? 'completed' : ($activeDifficulty ? 'locked' : 'available'));
                                ?>
                                <button type="button" class="quiz-link difficulty-choice<?= $completed ? ' difficulty-completed' : '' ?>" data-difficulty="<?= $value ?>" data-completed="<?= $completed ? 'true' : 'false' ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>" aria-label="<?= $label . ', ' . $state ?>" <?= $activeDifficulty || $completed ? 'disabled' : '' ?>><span class="difficulty-label"><?= $label ?><?php if ($completed): ?><small>Completed</small><?php endif; ?></span><span class="difficulty-icon" aria-hidden="true"><?= $active || $completed ? '&#10003;' : ($activeDifficulty ? '&#128274;' : '') ?></span></button>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($round['complete'] && !$activeDifficulty): ?>
                            <button type="button" id="nextRoundButton" data-round="<?= $round['current'] ?>">Start Round <?= $round['current'] + 1 ?></button>
                            <p id="nextRoundStatus" role="status" aria-live="polite"></p>
                        <?php elseif (!$activeDifficulty): ?>
                            <div class="difficulty-actions">
                                <button type="button" id="clearDifficulty" class="quiz-secondary" disabled>Clear Selection</button>
                                <button type="submit" id="startQuizButton" disabled>Start Quiz</button>
                            </div>
                            <p id="difficultyStatus" role="status" aria-live="polite"></p>
                        <?php endif; ?>
                    </form>
                </section>
                <section class="dashboard-panel">
                    <h3>&#127942; Top 3 Players</h3>
                    <?php if (!$topPlayers): ?>
                        <p>No rankings yet. Complete a quiz or earn Banana points to join!</p>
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
                    <dl class="completion-counts" aria-label="Completed attempts by difficulty">
                        <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label): ?>
                            <div data-difficulty="<?= $value ?>"><dt><?= $label ?>:</dt><dd><?= (int) $stats[$value . '_completed'] ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <p>Passed rounds: <strong><?= $passedRounds ?></strong> · Current round: <?= $round['current'] ?></p>
                    <?php if (!$results): ?><p>No completed quizzes yet.</p><?php else: ?>
                        <div class="results-scroll" role="region" aria-label="Recent quiz results" tabindex="0">
                        <table class="results-table">
                            <thead><tr><th scope="col">Round</th><th scope="col">Level</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Completed</th></tr></thead>
                            <tbody><?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?= (int) $result['round_no'] ?></td>
                                    <td><?= escapeDashboard(ucfirst($result['difficulty'])) ?></td>
                                    <td><?= (int) $result['score'] ?>/4</td>
                                    <td><span class="result-status <?= in_array($result['result_status'], ['passed', 'bonus_passed'], true) ? 'passed' : 'not-passed' ?>"><?= escapeDashboard(['passed' => '✓ Passed', 'bonus_passed' => '✓ Bonus Passed', 'bonus_pending' => 'Bonus Pending', 'not_passed' => '✗ Not Passed'][$result['result_status']]) ?></span></td>
                                    <td><?php if ($result['completed_at'] !== null): ?><time datetime="<?= escapeDashboard(str_replace(' ', 'T', $result['completed_at'])) ?>"><?= escapeDashboard($result['completed_date']) ?><br><?= escapeDashboard($result['completed_time']) ?></time><?php else: ?>Not recorded<?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table>
                        </div>
                        <p class="results-note">Each level's nth attempt belongs to round n, including older repeats. Resolved results complete a level; passed rounds require all three levels to pass. Times shown as recorded.</p>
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
            <li>Answer four IT questions. Each has a 45-second timer, and each correct answer earns one quiz point.</li>
            <li>Score 3/4 or 4/4 to pass normally. A score of 2/4 unlocks a <strong>Banana Bonus Challenge</strong> with up to three attempts.</li>
            <li>Solve the bonus to earn Bonus Passed. Your score stays 2/4; the bonus does not award Banana points.</li>
            <li>During a question, use <strong>Get Hint</strong> and solve a Banana puzzle to unlock its hint and earn 10 Banana points once. The timer keeps running; each wrong puzzle answer deducts 10 seconds.</li>
            <li>Click <strong>Pause Quiz</strong> or <strong>Back to Dashboard</strong> to pause and save your progress. Use Resume Quiz to continue.</li>
            <li>Complete each difficulty once, in any order, to finish a round. Passed, Bonus Passed and Not Passed all count; a pending bonus must be resolved first.</li>
            <li>A passed round needs passes at all three difficulties. When a round is complete, click <strong>Start Round N</strong> to begin the next round, then choose a difficulty.</li>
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
        const nextRoundButton = document.getElementById('nextRoundButton');
        if (nextRoundButton) {
            nextRoundButton.addEventListener('click', async () => {
                if (nextRoundButton.disabled) return;
                nextRoundButton.disabled = true;
                const status = document.getElementById('nextRoundStatus');
                status.textContent = 'Starting next round...';
                try {
                    const token = await getCsrfToken();
                    const response = await fetch('../backend/quiz.php?action=next_round', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                        body: JSON.stringify({ current_round: Number(nextRoundButton.dataset.round) })
                    });
                    const result = await response.json();
                    if (response.status === 401) {
                        window.location.href = 'login.html';
                        return;
                    }
                    if (response.status === 409 || response.ok) {
                        window.location.reload();
                        return;
                    }
                    throw new Error(result.message || 'Could not start the next round.');
                } catch (error) {
                    status.textContent = error.message || 'Could not confirm the next round. Refresh and try again.';
                    nextRoundButton.disabled = false;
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
