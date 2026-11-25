<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Project design, game logic and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */
require __DIR__ . '/pages.php';
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    pageResponse(405, ['message' => 'GET or POST request required.']);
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        pageResponse(403, ['message' => 'Invalid security token. Reload Results History.']);
    }
    $deleteGame = $_POST['game_id'] ?? '';
    if (($_POST['action'] ?? '') !== 'delete_game' || !is_string($deleteGame) ||
        !ctype_digit($deleteGame) || !filter_var($deleteGame, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        pageResponse(400, ['message' => 'Invalid game history request.']);
    }
}

$statusLabels = ['passed' => 'Passed', 'bonus_passed' => 'Bonus Passed',
    'not_passed' => 'Not Passed', 'bonus_pending' => 'Bonus Pending'];
try {
    require __DIR__ . '/config.php';
    $player = getPlayerProfile($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        deleteSavedGame($pdo, (int) $deleteGame);
        pageResponse(200, ['message' => 'Game history deleted.']);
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
        $timing = isset($result['timing']) ? json_decode($result['timing'], true) : null;
        $bonusUsed = $result['bonus_used'] ??
            (((int) $result['bonus_attempts'] > 0 || $result['bonus_state'] !== null) ? true : null);
        $bonusPassed = $result['resolved_status'] === 'bonus_passed' ? 'Yes'
            : ($bonusUsed === null ? 'Not recorded' : (!$bonusUsed ? 'Not Attempted'
            : ($result['resolved_status'] === 'bonus_pending' ? 'Pending' : 'No')));
        $answers = [];
        foreach (($timing['answers'] ?? []) as $answer) {
            $answers[] = [
                'number' => (int) $answer['number'],
                'duration' => isset($answer['seconds']) ? round($answer['seconds'], 1) . ' seconds' : 'Not recorded',
                'outcome' => ['correct' => 'Correct', 'wrong' => 'Wrong', 'timed_out' => 'Timed out'][$answer['outcome'] ?? ''] ?? 'Not recorded'
            ];
        }
        // Explicit public fields exclude bonus_state, solutions and attempt tokens.
        $history[(int) $result['game_id']][] = [
            'difficulty' => ucfirst($result['difficulty']), 'score' => (int) $result['score'],
            'status' => $statusLabels[$result['resolved_status']],
            'completed' => $result['completed_at'] === null ? 'Completion time not recorded' : $result['completed_date'] . ' ' . $result['completed_time'],
            'hint_used' => $result['hint_used'] === null ? 'Not recorded' : ($result['hint_used'] ? 'Yes' : 'No'),
            'duration' => isset($timing['total_seconds']) ? round($timing['total_seconds'], 1) . ' seconds' : 'Not recorded',
            'hint_unlocked' => !isset($result['hint_unlocked']) ? 'Not recorded' : ($result['hint_unlocked'] ? 'Yes' : 'No'),
            'bonus_used' => $bonusUsed === null ? 'Not recorded' : ($bonusUsed ? 'Yes' : 'No'),
            'bonus_passed' => $bonusPassed, 'answers' => $answers,
            'bonus_attempts' => ((int) $result['bonus_attempts'] > 0 || $result['resolved_status'] === 'bonus_pending') ? (int) $result['bonus_attempts'] : null
        ];
    }
    krsort($history);
    $games = [];
    foreach ($history as $id => $items) {
        $games[] = ['id' => $id, 'current' => $id === $game['game_id'],
            'can_delete' => $id < $game['game_id'], 'results' => $items];
    }
    pageResponse(200, ['player' => pagePlayer($player), 'game' => pageGame($game),
        'history' => $games, 'csrf' => $_SESSION['csrf']]);
} catch (InvalidArgumentException $e) {
    pageResponse(409, ['message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    pageResponse(503, ['message' => 'Results unavailable. Please try again later.']);
}
