<?php
require __DIR__ . '/../backend/profile.php';
header('Cache-Control: no-store');
if (!isLoggedIn()) { header('Location: login.html'); exit; }

function escapeResults(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$statusLabels = ['passed' => 'Passed', 'bonus_passed' => 'Bonus Passed',
    'not_passed' => 'Not Passed', 'bonus_pending' => 'Bonus Pending'];
try {
    require __DIR__ . '/../backend/config.php';
    $player = getPlayerProfile($pdo);
    // Read only: never initialise or advance current_round from this page.
    $stmt = $pdo->prepare("SELECT difficulty, score, resolved_status, round_no,
        completed_at, hint_used, bonus_attempts,
        TO_CHAR(completed_at, 'DD Mon YYYY') AS completed_date,
        TO_CHAR(completed_at, 'FMHH12:MI AM') AS completed_time
        FROM (" . quizRoundResultsSql(true) . ") AS round_results
        ORDER BY round_no DESC, difficulty");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stats = quizRoundState($results);
    $rounds = [];
    $completedQuizzes = 0;
    $passedQuizzes = 0;
    $best = null;
    foreach ($results as $result) {
        $rounds[(int) $result['round_no']][$result['difficulty']] = $result;
        if (in_array($result['resolved_status'], ['passed', 'bonus_passed', 'not_passed'], true)) $completedQuizzes++;
        if (in_array($result['resolved_status'], ['passed', 'bonus_passed'], true)) $passedQuizzes++;
        $best = max($best ?? 0, (int) $result['score']);
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit('Results unavailable. Please try again later.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results History - Book Quiz Champ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="container results-container">
    <h1 class="game-brand"><img class="game-logo" src="images/book-quiz-logo.png" alt="Book Quiz Champ"></h1>
    <h2>Results History</h2>
    <p class="results-player"><strong><?= escapeResults($player['name']) ?></strong> &middot; <?= escapeResults(playerDisplayId((int) $player['id'])) ?></p>
    <dl class="history-stats" aria-label="Your results summary">
        <div><dt>Completed quizzes</dt><dd><?= $completedQuizzes ?></dd></div>
        <div><dt>Passed quizzes</dt><dd><?= $passedQuizzes ?></dd></div>
        <div><dt>Passed rounds</dt><dd><?= $stats['passed_rounds'] ?></dd></div>
        <div><dt>Best score</dt><dd><?= $best === null ? 'Not recorded' : $best . '/4' ?></dd></div>
    </dl>
    <?php if (!$rounds): ?>
        <p>No quiz results yet. Your history will appear here after you finish a quiz.</p>
    <?php else: ?>
        <p class="results-note">Each level's nth attempt belongs to round n, including older repeats. Missing results stay unrecorded. Times show the stored quiz submission time; bonus resolution times are not recorded.</p>
        <?php foreach ($rounds as $number => $levels): ?>
            <?php $roundState = quizRoundState(array_values($levels), $number); ?>
            <section class="history-round" aria-labelledby="round-<?= $number ?>">
                <h3 id="round-<?= $number ?>">Round <?= $number ?></h3>
                <p class="history-round-status"><?= $roundState['complete'] ? 'Round Completed' : 'In Progress' ?> &middot; <?= $roundState['passed_rounds'] === 1 ? 'Round Passed' : 'Not Fully Passed' ?></p>
                <div class="history-levels">
                    <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $difficulty => $label): ?>
                        <?php $result = $levels[$difficulty] ?? null; ?>
                        <article class="history-level">
                            <h4><?= $label ?></h4>
                            <?php if (!$result): ?>
                                <p>No result recorded</p>
                            <?php else: ?>
                                <?php
                                    $status = $result['resolved_status'];
                                    $passed = in_array($status, ['passed', 'bonus_passed'], true);
                                ?>
                                <p class="history-score"><?= (int) $result['score'] ?>/4 <span class="result-status <?= $passed ? 'passed' : 'not-passed' ?>"><?= escapeResults($statusLabels[$status] ?? 'Not recorded') ?></span></p>
                                <p class="history-time">
                                    <?php if ($result['completed_at'] === null): ?>
                                        Completion time: Not recorded
                                    <?php else: ?>
                                        <time datetime="<?= escapeResults(str_replace(' ', 'T', $result['completed_at'])) ?>"><?= escapeResults($result['completed_date']) ?><br><?= escapeResults($result['completed_time']) ?></time>
                                    <?php endif; ?>
                                </p>
                                <details class="history-details">
                                    <summary>View Details</summary>
                                    <dl>
                                        <div><dt>Round</dt><dd><?= $number ?></dd></div>
                                        <div><dt>Difficulty</dt><dd><?= $label ?></dd></div>
                                        <div><dt>Hint used</dt><dd><?= $result['hint_used'] === null ? 'Not recorded' : ($result['hint_used'] ? 'Yes' : 'No') ?></dd></div>
                                        <?php if ((int) $result['bonus_attempts'] > 0 || in_array($status, ['bonus_passed', 'bonus_pending'], true)): ?>
                                            <div><dt>Bonus attempts</dt><dd><?= (int) $result['bonus_attempts'] ?> / 3</dd></div>
                                            <div><dt>Bonus status</dt><dd><?= $status === 'bonus_passed' ? 'Bonus Passed' : ($status === 'bonus_pending' ? 'Pending' : 'Not Passed') ?></dd></div>
                                        <?php endif; ?>
                                    </dl>
                                </details>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
    <a class="quiz-link" href="dashboard.php">Back to Dashboard</a>
</main>
</body>
</html>
