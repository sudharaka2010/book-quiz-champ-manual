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
        WHERE user_id = :id ORDER BY completed_at DESC, id DESC LIMIT 10');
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
        <h1>Book Quiz Champ</h1>

        <h2>Welcome,
            <?= $name ?>!
        </h2>

        <?php if ($player['profile_image']): ?>
            <img class="profile-avatar" src="../backend/profile.php?action=image" alt="Your profile picture">
        <?php else: ?>
            <div class="profile-avatar default-avatar" role="img" aria-label="Default avatar">&#128100;</div>
        <?php endif; ?>
        <p class="profile-summary"><?= escapeDashboard(playerDisplayId((int) $player['id'])) ?> &middot; <a href="profile.php">Edit Profile</a></p>

        <section class="player-stats" aria-label="Quiz statistics">
            <p><strong><?= (int) $stats['completed'] ?></strong>Completed</p>
            <p><strong><?= (int) $stats['passed'] ?></strong>Passed</p>
            <p><strong><?= $stats['completed'] ? (int) $stats['best'] . '/4' : '—' ?></strong>Best Score</p>
        </section>

        <p><strong>Banana Points:</strong> <?= $bananaPoints ?></p>

        <?php if ($progress): ?>
            <section>
                <h3>Continue Playing</h3>
                <p><?= escapeDashboard(ucfirst($progress['difficulty'])) ?> &middot; Question <?= (int) $progress['question_index'] + 1 ?> of 4</p>
                <p><strong><?= $progress['paused_at'] !== null ? 'Paused' : 'In progress' ?></strong>
                    &middot; Time left: <?= sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) ?></p>
                <p><?= $progress['paused_at'] !== null
                    ? 'Your quiz is paused. Continue from where you stopped.'
                    : 'The question timer continues while you are away. An expired question earns no points.' ?></p>
                <a class="quiz-link quiz-secondary" href="quiz.html?difficulty=<?= escapeDashboard($progress['difficulty']) ?>&amp;resume=1">Resume Quiz</a>
            </section>
        <?php endif; ?>

        <h3>IT Quiz Book</h3>
        <p>Choose your difficulty to start playing.</p>


        <section class="difficulty-options">
            <a class="quiz-link" href="quiz.html?difficulty=easy">Easy</a>
            <a class="quiz-link" href="quiz.html?difficulty=medium">Medium</a>
            <a class="quiz-link" href="quiz.html?difficulty=hard">Hard</a>
        </section>

        <section>
            <h3>Recent Quiz Results</h3>
            <?php if (!$results): ?><p>No completed quizzes yet.</p><?php else: ?>
                <div class="results-scroll">
                    <table class="results-table">
                        <thead><tr><th>Level</th><th>Score</th><th>Result</th><th>Completed</th></tr></thead>
                        <tbody><?php foreach ($results as $result): ?>
                            <tr>
                                <td><?= escapeDashboard(ucfirst($result['difficulty'])) ?></td>
                                <td><?= (int) $result['score'] ?>/4</td>
                                <td><?= $result['score'] >= 3 ? 'Passed' : 'Not Passed' ?></td>
                                <td><?= escapeDashboard(date('d M Y H:i', strtotime($result['completed_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <section>
            <h3>Achievements</h3>
            <p>Complete one quiz, pass one quiz, score 4/4, or pass all three levels.</p>
            <div class="achievement-list">
                <?php foreach ($achievements as $label => $earned): ?>
                    <span class="achievement <?= $earned ? 'earned' : '' ?>"><?= $earned ? '✓ ' : '' ?><?= escapeDashboard($label) ?><?= $earned ? '' : ' (locked)' ?></span>
                <?php endforeach; ?>
            </div>
        </section>

        <button id="logoutButton" type="button">
            Logout
        </button>

        <p id="message" role="status" aria-live="polite"></p>
    </main>

    <script src="js/auth.js"></script>
</body>

</html>
