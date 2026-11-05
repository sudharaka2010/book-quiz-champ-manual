<?php

require __DIR__ . '/../backend/profile.php';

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
        COUNT(*) FILTER (WHERE score >= 3) AS passed,
        COALESCE(MAX(score), 0) AS best,
        COUNT(DISTINCT difficulty) FILTER (WHERE score >= 3) AS passed_levels,
        COUNT(*) FILTER (WHERE difficulty = \'easy\') AS easy_completed,
        COUNT(*) FILTER (WHERE difficulty = \'medium\') AS medium_completed,
        COUNT(*) FILTER (WHERE difficulty = \'hard\') AS hard_completed
        FROM quiz_results WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM banana_rewards WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $bananaPoints = (int) $stmt->fetchColumn();
    // The nth completion of each difficulty fills that difficulty in round n.
    // Format the stored wall-clock timestamp without applying PHP's timezone.
    $stmt = $pdo->prepare('SELECT difficulty, score, completed_at,
        ROW_NUMBER() OVER (PARTITION BY difficulty ORDER BY completed_at ASC NULLS LAST, id ASC) AS round_no,
        TO_CHAR(completed_at, \'DD Mon YYYY\') AS completed_date,
        TO_CHAR(completed_at, \'FMHH12:MI AM\') AS completed_time
        FROM quiz_results WHERE user_id = :id
        ORDER BY completed_at DESC NULLS LAST, id DESC LIMIT 3');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT difficulty, question_index, deadline, paused_at FROM quiz_progress WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
    $remainingSeconds = $progress ? (int) ceil(quizSecondsLeft($progress)) : 0;
    $achievements = [
        'First Quiz' => $stats['completed'] > 0,
        'First Pass' => $stats['passed'] > 0,
        'Perfect Score' => $stats['best'] == 4,
        'All Levels' => $stats['passed_levels'] == 3
    ];
} catch (Throwable $e) {
    http_response_code(503);
    exit('Dashboard unavailable. Apply database/profile_progress.sql in pgAdmin, then reload.');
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
                    <?php else: ?>
                        <p>No unfinished quiz. Choose a difficulty to start playing.</p>
                    <?php endif; ?>
                </section>
                <section class="dashboard-panel">
                    <h3>IT Quiz Book</h3>
                    <p><?= $progress ? 'Finish your current quiz before starting another difficulty.' : 'Choose a difficulty, then click Start Quiz.' ?></p>
                    <?php if ($progress): ?>
                        <p>Active difficulty: <strong><?= escapeDashboard(ucfirst($progress['difficulty'])) ?></strong></p>
                    <?php endif; ?>
                    <form id="difficultyForm">
                        <div class="difficulty-options" role="group" aria-label="Quiz difficulty">
                            <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label): ?>
                                <?php $active = $progress && $progress['difficulty'] === $value; ?>
                                <button type="button" class="quiz-link difficulty-choice" data-difficulty="<?= $value ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>" aria-label="<?= $label ?><?= $progress ? ($active ? ', active quiz' : ', locked') : '' ?>" <?= $progress ? 'disabled' : '' ?>><span><?= $label ?></span><span class="difficulty-icon" aria-hidden="true"><?= $progress ? ($active ? '&#10003;' : '&#128274;') : '' ?></span></button>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$progress): ?>
                            <div class="difficulty-actions">
                                <button type="button" id="clearDifficulty" class="quiz-secondary" disabled>Clear Selection</button>
                                <button type="submit" id="startQuizButton" disabled>Start Quiz</button>
                            </div>
                            <p id="difficultyStatus" role="status" aria-live="polite"></p>
                        <?php endif; ?>
                    </form>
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
                    <?php if (!$results): ?><p>No completed quizzes yet.</p><?php else: ?>
                        <div class="results-scroll" role="region" aria-label="Recent quiz results" tabindex="0">
                        <table class="results-table">
                            <thead><tr><th scope="col">Round</th><th scope="col">Level</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Completed</th></tr></thead>
                            <tbody><?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?= (int) $result['round_no'] ?></td>
                                    <td><?= escapeDashboard(ucfirst($result['difficulty'])) ?></td>
                                    <td><?= (int) $result['score'] ?>/4</td>
                                    <td><span class="result-status <?= $result['score'] >= 3 ? 'passed' : 'not-passed' ?>"><?= $result['score'] >= 3 ? '&#10003; Passed' : '&#10007; Not Passed' ?></span></td>
                                    <td><?php if ($result['completed_at'] !== null): ?><time datetime="<?= escapeDashboard(str_replace(' ', 'T', $result['completed_at'])) ?>"><?= escapeDashboard($result['completed_date']) ?><br><?= escapeDashboard($result['completed_time']) ?></time><?php else: ?>Not recorded<?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table>
                        </div>
                        <p class="results-note">Completion times shown as recorded.</p>
                    <?php endif; ?>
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

    <script src="js/auth.js"></script>
    <script>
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
                const locked = Boolean(selectedDifficulty) && !selected;
                const label = button.dataset.difficulty[0].toUpperCase() + button.dataset.difficulty.slice(1);
                button.setAttribute('aria-pressed', String(selected));
                button.setAttribute('aria-label', label + (selected ? ', selected' : locked ? ', locked' : ''));
                button.querySelector('.difficulty-icon').textContent = selected ? '\u2713' : locked ? '\uD83D\uDD12' : '';
                button.disabled = startingQuiz || locked;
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
