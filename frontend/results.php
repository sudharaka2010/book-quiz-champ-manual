<?php
require __DIR__ . '/../backend/profile.php';
header('Cache-Control: no-store');
if (!isLoggedIn()) { header('Location: login.html'); exit; }

function escapeResults(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function deleteSavedGame(PDO $pdo, int $gameId): void
{
    $playerId = (int) $_SESSION['player_id'];
    $pdo->beginTransaction();
    try {
        // Use the gameplay lock so replay and deletion cannot race.
        $stmt = $pdo->prepare('SELECT pg_advisory_xact_lock(7241, :id)');
        $stmt->execute(['id' => $playerId]);
        $stmt = $pdo->prepare('SELECT current_game FROM users WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $playerId]);
        $currentGame = (int) $stmt->fetchColumn();
        if ($gameId < 1 || $gameId >= $currentGame) {
            throw new InvalidArgumentException('Only past game history can be deleted. Your current game is protected.');
        }
        $stmt = $pdo->prepare("SELECT 1 FROM quiz_results WHERE user_id = :id AND game_id = :game AND result_status = 'bonus_pending'");
        $stmt->execute(['id' => $playerId, 'game' => $gameId]);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('Finish the pending Banana Bonus Challenge before deleting this game.');
        }
        $stmt = $pdo->prepare('DELETE FROM quiz_results WHERE user_id = :id AND game_id = :game');
        $stmt->execute(['id' => $playerId, 'game' => $gameId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$deleteError = '';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Invalid security token. Reload Results History.');
    }
    $deleteGame = $_POST['game_id'] ?? '';
    if (($_POST['action'] ?? '') !== 'delete_game' || !is_string($deleteGame) ||
        !ctype_digit($deleteGame) || !filter_var($deleteGame, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        http_response_code(400);
        exit('Invalid game history request.');
    }
}

$statusLabels = ['passed' => 'Passed', 'bonus_passed' => 'Bonus Passed',
    'not_passed' => 'Not Passed', 'bonus_pending' => 'Bonus Pending'];
try {
    require __DIR__ . '/../backend/config.php';
    $player = getPlayerProfile($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            deleteSavedGame($pdo, (int) $deleteGame);
            header('Location: results.php', true, 303);
            exit;
        } catch (InvalidArgumentException $e) {
            http_response_code(409);
            $deleteError = $e->getMessage();
        }
    }
    $game = getPlayerGameState($pdo, (int) $_SESSION['player_id']);
    $stmt = $pdo->prepare("SELECT *,
        COALESCE(result_status, CASE WHEN score >= 3 THEN 'passed' ELSE 'not_passed' END) AS resolved_status,
        TO_CHAR(completed_at, 'DD Mon YYYY') AS completed_date,
        TO_CHAR(completed_at, 'FMHH12:MI AM') AS completed_time
        FROM quiz_results WHERE user_id = :id
        ORDER BY completed_at ASC NULLS LAST, id ASC");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $history = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $result) {
        $history[(int) $result['game_id']][] = $result;
    }
    krsort($history);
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
    <dl class="history-stats" aria-label="Your official results summary">
        <div><dt>Completed difficulties</dt><dd><?= count($game['completed']) ?>/3</dd></div>
        <div><dt>Passed quizzes</dt><dd><?= $game['passed'] ?></dd></div>
        <div><dt>Overall points</dt><dd><?= $game['overall_points'] ?></dd></div>
        <div><dt>Best quiz score</dt><dd><?= $game['best'] === null ? 'Not recorded' : $game['best'] . '/4' ?></dd></div>
    </dl>
    <p class="results-note">Summary: current Game <?= $game['game_id'] ?>. Leaderboard statistics use your highest-scoring completed game. Dates show quiz submission time.</p>
    <?php if ($deleteError): ?><p class="quiz-feedback error" role="alert"><?= escapeResults($deleteError) ?></p><?php endif; ?>
    <div class="history-scroll" role="region" aria-label="Saved game history" tabindex="0">
    <?php if (!$history): ?><p>No quiz results yet.</p><?php endif; ?>
    <?php foreach ($history as $gameId => $gameResults): ?>
        <section aria-label="Game <?= $gameId ?> results">
            <div class="history-game-heading">
                <h3>Game <?= $gameId ?><?= $gameId === $game['game_id'] ? ' (Current)' : '' ?></h3>
                <?php if ($gameId < $game['game_id']): ?>
                    <button type="button" class="history-delete" data-game="<?= $gameId ?>" aria-label="Delete Game <?= $gameId ?> history" title="Delete Game <?= $gameId ?> history"><span aria-hidden="true">&#128465;</span></button>
                <?php endif; ?>
            </div>
            <div class="history-levels">
                <?php foreach ($gameResults as $result): ?>
                    <?php
                        $timing = isset($result['timing']) ? json_decode($result['timing'], true) : null;
                        $bonusUsed = $result['bonus_used'] ??
                            (((int) $result['bonus_attempts'] > 0 || $result['bonus_state'] !== null) ? true : null);
                        $bonusPassed = $result['resolved_status'] === 'bonus_passed' ? 'Yes'
                            : ($bonusUsed === null ? 'Not recorded' : (!$bonusUsed ? 'Not Attempted'
                            : ($result['resolved_status'] === 'bonus_pending' ? 'Pending' : 'No')));
                    ?>
                    <article class="history-level">
                        <h4><?= escapeResults(ucfirst($result['difficulty'])) ?></h4>
                        <p><?= (int) $result['score'] ?>/4 &middot; <?= escapeResults($statusLabels[$result['resolved_status']]) ?></p>
                        <p class="history-time"><?= $result['completed_at'] === null ? 'Completion time not recorded' : escapeResults($result['completed_date'] . ' ' . $result['completed_time']) ?></p>
                        <p>Hint used: <?= $result['hint_used'] === null ? 'Not recorded' : ($result['hint_used'] ? 'Yes' : 'No') ?></p>
                        <p>Total quiz time: <?= isset($timing['total_seconds']) ? escapeResults((string) round($timing['total_seconds'], 1)) . ' seconds' : 'Not recorded' ?></p>
                        <p>Hint unlocked: <?= !isset($result['hint_unlocked']) ? 'Not recorded' : ($result['hint_unlocked'] ? 'Yes' : 'No') ?></p>
                        <p>Bonus used: <?= $bonusUsed === null ? 'Not recorded' : ($bonusUsed ? 'Yes' : 'No') ?> &middot; Bonus passed: <?= escapeResults($bonusPassed) ?></p>
                        <?php if ($timing && !empty($timing['answers'])): ?>
                            <details class="history-timing">
                                <summary>Question timings</summary>
                                <?php foreach ($timing['answers'] as $answer): ?>
                                    <p>Question <?= (int) $answer['number'] ?> &mdash; <?= isset($answer['seconds']) ? escapeResults((string) round($answer['seconds'], 1)) . ' seconds' : 'Not recorded' ?> &middot; <?= escapeResults(['correct' => 'Correct', 'wrong' => 'Wrong', 'timed_out' => 'Timed out'][$answer['outcome'] ?? ''] ?? 'Not recorded') ?></p>
                                <?php endforeach; ?>
                            </details>
                        <?php else: ?><p>Question timings: Not recorded</p><?php endif; ?>
                        <?php if ((int) $result['bonus_attempts'] > 0 || $result['resolved_status'] === 'bonus_pending'): ?>
                            <p>Bonus attempts: <?= (int) $result['bonus_attempts'] ?>/3</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    </div>
    <a class="quiz-link" href="dashboard.php">Back to Dashboard</a>
</main>
<dialog id="deleteHistoryDialog" class="how-to-play-dialog" aria-labelledby="deleteHistoryTitle" aria-describedby="deleteHistoryMessage">
    <h2 id="deleteHistoryTitle">Delete game history</h2>
    <p id="deleteHistoryMessage"></p>
    <form method="post" action="results.php">
        <input type="hidden" name="action" value="delete_game">
        <input type="hidden" name="csrf" value="<?= escapeResults($_SESSION['csrf']) ?>">
        <input type="hidden" name="game_id" id="deleteGameId">
        <div class="history-delete-actions">
            <button type="button" class="quiz-secondary" id="cancelHistoryDelete" autofocus>Cancel</button>
            <button type="submit" class="history-confirm-delete">Delete</button>
        </div>
    </form>
</dialog>
<script>
    const deleteDialog = document.getElementById('deleteHistoryDialog');
    document.querySelectorAll('.history-delete').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('deleteGameId').value = button.dataset.game;
            document.getElementById('deleteHistoryMessage').textContent =
                'Delete Game ' + button.dataset.game + ' history? This action cannot be undone.';
            deleteDialog.showModal();
        });
    });
    document.getElementById('cancelHistoryDelete').addEventListener('click', () => deleteDialog.close());
</script>
</body>
</html>
