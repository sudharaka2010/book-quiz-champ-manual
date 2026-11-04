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
        COUNT(DISTINCT difficulty) FILTER (WHERE score >= 3) AS passed_levels
        FROM quiz_results WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM banana_rewards WHERE user_id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $bananaPoints = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT difficulty, score, completed_at FROM quiz_results
        WHERE user_id = :id ORDER BY completed_at DESC, id DESC LIMIT 3');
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
                    <p>Choose your difficulty to start playing.</p>
                    <div class="difficulty-options">
                        <a class="quiz-link" href="quiz.html?difficulty=easy">Easy</a>
                        <a class="quiz-link" href="quiz.html?difficulty=medium">Medium</a>
                        <a class="quiz-link" href="quiz.html?difficulty=hard">Hard</a>
                    </div>
                </section>
            </div>

            <div class="dashboard-overview">
                <section class="dashboard-panel">
                    <h3>Recent Results</h3>
                    <?php if (!$results): ?><p>No completed quizzes yet.</p><?php else: ?>
                        <table class="results-table">
                            <thead><tr><th scope="col">Level</th><th scope="col">Score</th><th scope="col">Result</th></tr></thead>
                            <tbody><?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?= escapeDashboard(ucfirst($result['difficulty'])) ?></td>
                                    <td><?= (int) $result['score'] ?>/4</td>
                                    <td><?= $result['score'] >= 3 ? 'Passed' : 'Not Passed' ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table>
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
</body>

</html>
