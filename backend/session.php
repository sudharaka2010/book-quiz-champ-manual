<?php

// Shared session settings for login and dashboard.
function startPlayerSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');

    session_name('book_quiz_session');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();

    // Log out after 30 minutes of inactivity.
    if (isset($_SESSION['last_activity']) &&
        time() - $_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    $_SESSION['last_activity'] = time();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['player_id']) &&
        ($_SESSION['email_verified'] ?? false) === true;
}

function quizSecondsLeft(array $quiz): float
{
    return max(0, $quiz['deadline'] - ($quiz['paused_at'] ?? microtime(true)));
}

// Finish or time out a question using server timestamps. Pauses shift both timestamps.
function recordQuizAnswer(array &$quiz, string $outcome, float $now): void
{
    $timing = &$quiz['timing'];
    $started = $timing['question_started_at'];
    $timing['answers'][] = [
        'number' => $quiz['index'] + 1,
        'seconds' => $started === null ? null : round(max(0, $now - $started), 3),
        'outcome' => $outcome
    ];
    $quiz['index']++;
    $timing['question_started_at'] = $now;
}

// The caller holds the player lock and commits result plus progress deletion together.
function finishQuiz(PDO $pdo): array
{
    $quiz = &$_SESSION['quiz'];
    $end = min(microtime(true), $quiz['deadline']);
    while ($quiz['index'] < 4) recordQuizAnswer($quiz, 'timed_out', $end);
    $timing = $quiz['timing'];
    $timing['total_seconds'] = $timing['started_at'] === null ? null
        : round(max(0, $end - $timing['started_at']), 3);
    // Completed records need durations, not working timestamps.
    unset($timing['started_at'], $timing['question_started_at']);
    $stmt = $pdo->prepare('INSERT INTO quiz_results
        (user_id, game_id, difficulty, score, result_status, hint_used, hint_unlocked, bonus_used, timing)
        VALUES (:player, :game, :difficulty, :score, :status, :used, :unlocked, FALSE, :timing) RETURNING *');
    $stmt->execute([
        'player' => $_SESSION['player_id'], 'game' => $quiz['game_id'],
        'difficulty' => $quiz['difficulty'], 'score' => $quiz['score'],
        'status' => $quiz['score'] >= 3 ? 'passed' : ($quiz['score'] === 2 ? 'bonus_pending' : 'not_passed'),
        'used' => $quiz['hint_used'] ? 'true' : 'false',
        'unlocked' => $quiz['hint_unlocked'] ? 'true' : 'false',
        'timing' => json_encode($timing, JSON_THROW_ON_ERROR)
    ]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $quiz['completed'] = true;
    unset($_SESSION['banana']);
    return publicQuizResult($result);
}

// Public result data never includes the stored Banana solution or token.
function publicQuizResult(array $row): array
{
    $status = $row['result_status'] ?? ($row['score'] >= 3 ? 'passed' : 'not_passed');
    return [
        'completed' => true, 'result_id' => (int) $row['id'],
        'game_id' => (int) $row['game_id'],
        'difficulty' => $row['difficulty'], 'score' => (int) $row['score'], 'total' => 4,
        'status' => $status, 'passed' => in_array($status, ['passed', 'bonus_passed'], true),
        'bonus_available' => $status === 'bonus_pending',
        'bonus_attempts' => (int) $row['bonus_attempts']
    ];
}

function pendingBonus(PDO $pdo): array|false
{
    $stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE user_id = :id
        AND result_status = 'bonus_pending' ORDER BY completed_at, id LIMIT 1 FOR UPDATE");
    $stmt->execute(['id' => $_SESSION['player_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// One official result per difficulty in each game, preserving legacy attempts.
function officialQuizResultsSql(bool $onePlayer = false): string
{
    $where = $onePlayer ? ' WHERE user_id = :id AND game_id = :game' : '';
    return "SELECT official.*,
        CASE WHEN resolved_status = 'bonus_passed' THEN
            CASE difficulty WHEN 'easy' THEN 5 WHEN 'medium' THEN 8 ELSE 10 END
        WHEN resolved_status = 'passed' THEN
            CASE difficulty WHEN 'easy' THEN 10 WHEN 'medium' THEN 15 ELSE 20 END
            + CASE WHEN score = 4 THEN 5 ELSE 0 END
            + CASE WHEN hint_used IS FALSE THEN 5 ELSE 0 END
        ELSE 0 END AS overall_points
        FROM (
            SELECT DISTINCT ON (user_id, game_id, difficulty) resolved.* FROM (
                SELECT quiz_results.*,
                    COALESCE(result_status, CASE WHEN score >= 3 THEN 'passed' ELSE 'not_passed' END) AS resolved_status
                FROM quiz_results" . $where . "
            ) AS resolved
            WHERE resolved_status IN ('passed', 'bonus_passed', 'not_passed')
            ORDER BY user_id, game_id, difficulty, completed_at ASC NULLS LAST, id ASC
        ) AS official";
}

function getPlayerGameState(PDO $pdo, int $playerId): array
{
    $stmt = $pdo->prepare('SELECT current_game FROM users WHERE id = :id');
    $stmt->execute(['id' => $playerId]);
    $gameId = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare(officialQuizResultsSql(true));
    $stmt->execute(['id' => $playerId, 'game' => $gameId]);
    $state = ['game_id' => $gameId, 'results' => [], 'completed' => [], 'complete' => false,
        'passed' => 0, 'best' => null, 'overall_points' => 0, 'no_hints_passes' => 0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $result) {
        $state['results'][$result['difficulty']] = $result;
        $state['completed'][] = $result['difficulty'];
        $state['passed'] += in_array($result['resolved_status'], ['passed', 'bonus_passed'], true) ? 1 : 0;
        $state['best'] = max($state['best'] ?? 0, (int) $result['score']);
        $state['overall_points'] += (int) $result['overall_points'];
        if ($result['resolved_status'] === 'passed' && $result['hint_used'] === false) $state['no_hints_passes']++;
    }
    $state['complete'] = count($state['completed']) === 3;
    $stmt = $pdo->prepare('SELECT * FROM quiz_progress WHERE user_id = :id');
    $stmt->execute(['id' => $playerId]);
    $state['progress'] = $stmt->fetch(PDO::FETCH_ASSOC);
    // A saved quiz has no reliable historical game identity. Never guess or discard it.
    $state['progress_conflict'] = $state['progress'] &&
        in_array($state['progress']['difficulty'], $state['completed'], true);
    $state['conflict_message'] = $state['progress_conflict']
        ? 'Saved quiz progress conflicts with a completed difficulty. Explicit game reconciliation is required; your progress has been preserved.'
        : '';
    return $state;
}

// Called inside the same player transaction lock used by quizzes and Banana.
function replayPlayerGame(PDO $pdo, int $expectedGame): void
{
    $game = getPlayerGameState($pdo, (int) $_SESSION['player_id']);
    if ($game['progress_conflict']) {
        throw new InvalidArgumentException($game['conflict_message']);
    }
    if ($game['game_id'] !== $expectedGame || !$game['complete'] ||
        $game['progress'] || pendingBonus($pdo)) {
        throw new InvalidArgumentException('Finish all three difficulties and any unfinished quiz or bonus before replaying. Refresh the dashboard if this game has already changed.');
    }
    $stmt = $pdo->prepare('UPDATE users SET current_game = current_game + 1 WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
}

// Resolve all gameplay and hints through the persisted selection, never a bank index.
function selectedQuizQuestion(array $quiz, array $questions): array
{
    $id = $quiz['question_ids'][$quiz['index']] ?? null;
    foreach ($questions[$quiz['difficulty']] as $item) {
        if ($item['id'] === $id) return $item;
    }
    throw new RuntimeException('Invalid selected question.');
}

// Sample without replacement, preferring unseen IDs and avoiding the last set.
function selectQuizQuestions(array $bank, array $history): array
{
    $seen = $history['seen'] ?? [];
    $previous = $history['previous'] ?? [];
    $groups = [[], [], []];
    foreach ($bank as $item) {
        $id = $item['id'];
        $group = in_array($id, $previous, true) ? 2 : (in_array($id, $seen, true) ? 1 : 0);
        $groups[$group][] = $id;
    }
    $selected = [];
    foreach ($groups as $pool) {
        while ($pool && count($selected) < 4) {
            $position = random_int(0, count($pool) - 1);
            $selected[] = $pool[$position];
            array_splice($pool, $position, 1);
        }
    }
    if (count($selected) !== 4) throw new RuntimeException('Question bank is too small.');
    for ($i = 3; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$selected[$i], $selected[$j]] = [$selected[$j], $selected[$i]];
    }
    return $selected;
}

// Serialize quiz requests across sessions for the same player, including Banana.
function loadQuizProgress(PDO $pdo): void
{
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT pg_advisory_xact_lock(7241, :id)');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $stmt = $pdo->prepare('SELECT * FROM quiz_progress WHERE user_id = :id FOR UPDATE');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo->query('SELECT timing FROM quiz_progress LIMIT 0');
    $pdo->query('SELECT timing, hint_unlocked, bonus_used FROM quiz_results LIMIT 0');
    unset($_SESSION['banana']);
    if ($row) {
        $game = getPlayerGameState($pdo, (int) $_SESSION['player_id']);
        if ($game['progress_conflict']) {
            unset($_SESSION['quiz']);
            throw new DomainException($game['conflict_message']);
        }
    }
    if (!$row) {
        unset($_SESSION['quiz']);
        return;
    }
    if (!array_key_exists('paused_at', $row) ||
        ($row['paused_at'] !== null && !is_finite((float) $row['paused_at'])) ||
        !in_array($row['difficulty'], ['easy', 'medium', 'hard'], true) ||
        $row['question_index'] < 0 || $row['question_index'] > 3 ||
        $row['score'] < 0 || $row['score'] > $row['question_index'] ||
        !is_finite((float) $row['deadline'])) {
        throw new RuntimeException('Invalid saved quiz.');
    }
    // NULL identifies a quiz saved before random selection was introduced.
    $legacy = ['easy' => [1, 2, 3, 4], 'medium' => [5, 6, 7, 8], 'hard' => [9, 10, 11, 12]];
    $ids = $row['question_ids'] === null ? $legacy[$row['difficulty']]
        : json_decode($row['question_ids'], true, 512, JSON_THROW_ON_ERROR);
    $bank = require __DIR__ . '/questions.php';
    $validIds = array_column($bank[$row['difficulty']], 'id');
    if (!is_array($ids) || !array_is_list($ids) || count($ids) !== 4 || count(array_unique($ids)) !== 4) {
        throw new RuntimeException('Invalid saved question selection.');
    }
    foreach ($ids as $id) {
        if (!is_int($id) || !in_array($id, $validIds, true)) {
            throw new RuntimeException('Unknown saved question.');
        }
    }
    $_SESSION['quiz'] = [
        'timing' => $row['timing'] === null ? [
            'game_id' => $game['game_id'], 'started_at' => null, 'question_started_at' => null,
            'answers' => array_map(fn($number) => ['number' => $number, 'seconds' => null, 'outcome' => null],
                $row['question_index'] > 0 ? range(1, (int) $row['question_index']) : [])
        ] : json_decode($row['timing'], true, 512, JSON_THROW_ON_ERROR),
        'legacy_questions' => $row['question_ids'] === null,
        'game_id' => $game['game_id'],
        'question_ids' => $ids,
        'difficulty' => $row['difficulty'], 'index' => (int) $row['question_index'],
        'score' => (int) $row['score'], 'deadline' => (float) $row['deadline'],
        'hint_unlocked' => $row['hint_unlocked'] === true, 'completed' => false,
        'hint_used' => $row['hint_used'],
        'paused_at' => $row['paused_at'] === null ? null : (float) $row['paused_at']
    ];
    if (($_SESSION['quiz']['timing']['game_id'] ?? null) !== $game['game_id']) {
        throw new DomainException('Saved quiz belongs to a different game. Explicit reconciliation is required.');
    }
    if ($row['banana_state'] !== null) {
        $banana = json_decode($row['banana_state'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($banana) || !is_int($banana['question_id'] ?? null) ||
            !is_int($banana['solution'] ?? null) || $banana['solution'] < 0 ||
            $banana['solution'] > 9 || !is_bool($banana['attempted'] ?? null) ||
            !is_string($banana['question'] ?? null)) {
            throw new RuntimeException('Invalid saved puzzle.');
        }
        $_SESSION['banana'] = $banana;
    }
}

function saveQuizProgress(PDO $pdo): void
{
    $quiz = $_SESSION['quiz'] ?? null;
    if (!empty($quiz['legacy_questions'])) {
        // Record legacy questions before completion can remove the progress row.
        $stmt = $pdo->prepare('SELECT question_history FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['player_id']]);
        $history = json_decode($stmt->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
        $level = $quiz['difficulty'];
        $history[$level] = [
            'seen' => array_values(array_unique(array_merge($history[$level]['seen'] ?? [], $quiz['question_ids']))),
            'previous' => $quiz['question_ids']
        ];
        $stmt = $pdo->prepare('UPDATE users SET question_history = :history WHERE id = :id');
        $stmt->execute(['history' => json_encode($history, JSON_THROW_ON_ERROR), 'id' => $_SESSION['player_id']]);
    }
    if (!$quiz || $quiz['completed']) {
        $stmt = $pdo->prepare('DELETE FROM quiz_progress WHERE user_id = :id');
        $stmt->execute(['id' => $_SESSION['player_id']]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO quiz_progress
            (user_id, difficulty, question_index, score, deadline, paused_at, hint_unlocked, hint_used, banana_state, question_ids, timing)
            VALUES (:id, :difficulty, :position, :score, :deadline, :paused, :hint, :used, :banana, :questions, :timing)
            ON CONFLICT (user_id) DO UPDATE SET difficulty = EXCLUDED.difficulty,
            question_index = EXCLUDED.question_index, score = EXCLUDED.score,
            deadline = EXCLUDED.deadline, paused_at = EXCLUDED.paused_at, hint_unlocked = EXCLUDED.hint_unlocked,
            timing = EXCLUDED.timing, question_ids = EXCLUDED.question_ids, hint_used = EXCLUDED.hint_used, banana_state = EXCLUDED.banana_state, updated_at = CURRENT_TIMESTAMP');
        $stmt->execute([
            'id' => $_SESSION['player_id'], 'difficulty' => $quiz['difficulty'],
            'timing' => json_encode($quiz['timing'], JSON_THROW_ON_ERROR),
            'questions' => json_encode($quiz['question_ids'], JSON_THROW_ON_ERROR),
            'position' => $quiz['index'], 'score' => $quiz['score'],
            'deadline' => $quiz['deadline'], 'hint' => !empty($quiz['hint_unlocked']) ? 'true' : 'false',
            'paused' => $quiz['paused_at'] ?? null,
            'used' => isset($quiz['hint_used']) ? ($quiz['hint_used'] ? 'true' : 'false') : null,
            'banana' => isset($_SESSION['banana']) ? json_encode($_SESSION['banana'], JSON_THROW_ON_ERROR) : null
        ]);
    }
    $pdo->commit();
}
