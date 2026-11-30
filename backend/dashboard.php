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
require_once __DIR__ . '/leaderboard.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    pageResponse(405, ['message' => 'GET or POST request required.']);
}
try {
    require __DIR__ . '/config.php';
    $player = getPlayerProfile($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
            pageResponse(403, ['message' => 'Invalid security token. Reload the dashboard.']);
        }
        if (($_POST['action'] ?? '') === 'reset') {
            if (($_POST['confirmed'] ?? '') !== 'yes') {
                pageResponse(400, ['message' => 'Confirm Reset Game before continuing.']);
            }
            $playerId = (int) $_SESSION['player_id'];
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT pg_advisory_xact_lock(7241, :id)');
            $stmt->execute(['id' => $playerId]);
            foreach (['quiz_progress', 'quiz_results', 'banana_rewards'] as $table) {
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE user_id = :id");
                $stmt->execute(['id' => $playerId]);
            }
            $stmt = $pdo->prepare("UPDATE users SET current_game = 1, current_round = NULL,
                question_history = '{}'::jsonb WHERE id = :id");
            $stmt->execute(['id' => $playerId]);
            $pdo->commit();
            unset($_SESSION['quiz'], $_SESSION['banana']);
            pageResponse(200, ['message' => 'Game reset. Your account and profile are unchanged.']);
        }
        $expectedGame = $_POST['game_id'] ?? '';
        if (($_POST['action'] ?? '') !== 'replay' || !is_string($expectedGame) ||
            !ctype_digit($expectedGame) || (int) $expectedGame < 1) {
            pageResponse(400, ['message' => 'Invalid replay request.']);
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT pg_advisory_xact_lock(7241, :id)');
        $stmt->execute(['id' => $_SESSION['player_id']]);
        try {
            replayPlayerGame($pdo, (int) $expectedGame);
            $pdo->commit();
            unset($_SESSION['quiz'], $_SESSION['banana']);
            pageResponse(200, ['message' => 'New game started.']);
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            pageResponse(409, ['message' => $e->getMessage()]);
        }
    }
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
    $stmt = $pdo->prepare("SELECT id, difficulty, score, bonus_attempts FROM quiz_results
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
    $topPlayers = array_map('leaderboardPlayer', getLeaderboard($pdo, 'overall_points', 3));
    $publicProgress = $progress ? [
        'difficulty' => $progress['difficulty'], 'number' => (int) $progress['question_index'] + 1,
        'paused' => $progress['paused_at'] !== null,
        'remaining' => sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60)
    ] : null;
    $difficulties = [];
    foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label) {
        $active = $activeDifficulty === $value;
        $completed = in_array($value, $game['completed'], true);
        $difficulties[] = [
            'value' => $value, 'label' => $label, 'active' => $active, 'completed' => $completed,
            'disabled' => (bool) $activeDifficulty || $completed,
            'state' => $active ? 'in progress' : ($completed ? 'completed' : ($activeDifficulty ? 'locked' : 'available'))
        ];
    }
    pageResponse(200, [
        'player' => pagePlayer($player), 'game' => pageGame($game),
        'csrf' => $_SESSION['csrf'], 'banana_points' => $bananaPoints,
        'progress' => $publicProgress, 'pending_bonus' => $pendingBonus ?: null,
        'active_difficulty' => $activeDifficulty, 'achievements' => $achievements,
        'top_players' => $topPlayers, 'recent_results' => $results, 'difficulties' => $difficulties,
        'can_start' => !$activeDifficulty && !$game['complete'],
        'can_replay' => $game['complete'] && !$activeDifficulty
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
        if ($e instanceof PDOException && $e->getCode() === '42501') {
            pageResponse(503, ['message' => 'Game could not be reset because the application database role lacks permission. Ask the database owner to apply the grants in database/schema.sql. No reset changes were saved.']);
        }
        pageResponse(503, ['message' => 'Game could not be reset. No reset changes were saved. Please try again.']);
    }
    pageResponse(503, ['message' => 'Dashboard unavailable. Check the database schema and required migration.']);
}
