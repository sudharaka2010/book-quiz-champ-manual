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

// Public result data never includes the stored Banana solution or token.
function publicQuizResult(array $row): array
{
    $status = $row['result_status'] ?? ($row['score'] >= 3 ? 'passed' : 'not_passed');
    return [
        'completed' => true, 'result_id' => (int) $row['id'],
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

// Preserve existing labels: the nth attempt at each difficulty belongs to round n.
// Include pending bonuses in numbering, but only resolved outcomes complete a slot.
function quizRoundResultsSql(bool $onePlayer = false): string
{
    return "SELECT quiz_results.*,
        COALESCE(result_status, CASE WHEN score >= 3 THEN 'passed' ELSE 'not_passed' END) AS resolved_status,
        ROW_NUMBER() OVER (PARTITION BY user_id, difficulty ORDER BY completed_at ASC NULLS LAST, id ASC) AS round_no
        FROM quiz_results" . ($onePlayer ? ' WHERE user_id = :id' : '');
}

function quizRoundState(array $results, ?int $currentRound = null, bool $unfinishedQuiz = false): array
{
    $rounds = [];
    $occupied = [];
    foreach ($results as $result) {
        $occupied[(int) $result['round_no']] = true;
        if (in_array($result['resolved_status'], ['passed', 'bonus_passed', 'not_passed'], true)) {
            $rounds[(int) $result['round_no']][$result['difficulty']] = $result['resolved_status'];
        }
    }
    $current = 1;
    while (count($rounds[$current] ?? []) === 3) $current++;
    // Existing players keep partial rounds and active quizzes. Otherwise show
    // the latest completed round until they explicitly choose to advance.
    if ($currentRound !== null) $current = $currentRound;
    elseif (!$unfinishedQuiz && !isset($occupied[$current]) && $current > 1) $current--;
    $completed = 0;
    $passed = 0;
    foreach ($rounds as $outcomes) {
        if (count($outcomes) === 3) {
            $completed++;
            if (!in_array('not_passed', $outcomes, true)) $passed++;
        }
    }
    return ['current' => $current, 'completed' => array_keys($rounds[$current] ?? []),
        'complete' => count($rounds[$current] ?? []) === 3,
        'completed_rounds' => $completed, 'passed_rounds' => $passed];
}

function getQuizRoundState(PDO $pdo, int $playerId): array
{
    $stmt = $pdo->prepare('SELECT current_round FROM users WHERE id = :id');
    $stmt->execute(['id' => $playerId]);
    $savedRound = $stmt->fetchColumn();
    if ($savedRound === false) throw new RuntimeException('Player not found.');
    $stmt = $pdo->prepare(quizRoundResultsSql(true));
    $stmt->execute(['id' => $playerId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($savedRound === null) {
        $stmt = $pdo->prepare('SELECT 1 FROM quiz_progress WHERE user_id = :id');
        $stmt->execute(['id' => $playerId]);
        $initial = quizRoundState($results, null, (bool) $stmt->fetchColumn());
        // COALESCE prevents a concurrent dashboard read from overwriting a choice.
        $stmt = $pdo->prepare('UPDATE users SET current_round = COALESCE(current_round, :round)
            WHERE id = :id RETURNING current_round');
        $stmt->execute(['round' => $initial['current'], 'id' => $playerId]);
        $savedRound = $stmt->fetchColumn();
    }
    return quizRoundState($results, (int) $savedRound);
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
    unset($_SESSION['banana']);
    if (!$row) {
        if (empty($_SESSION['quiz']['completed'])) unset($_SESSION['quiz']);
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
    if ($row['question_ids'] === null) {
        // Record legacy questions before completion can remove the progress row.
        $stmt = $pdo->prepare('SELECT question_history FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['player_id']]);
        $history = json_decode($stmt->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
        $level = $row['difficulty'];
        $history[$level] = [
            'seen' => array_values(array_unique(array_merge($history[$level]['seen'] ?? [], $ids))),
            'previous' => $ids
        ];
        $stmt = $pdo->prepare('UPDATE users SET question_history = :history WHERE id = :id');
        $stmt->execute(['history' => json_encode($history, JSON_THROW_ON_ERROR), 'id' => $_SESSION['player_id']]);
    }
    $_SESSION['quiz'] = [
        'question_ids' => $ids,
        'difficulty' => $row['difficulty'], 'index' => (int) $row['question_index'],
        'score' => (int) $row['score'], 'deadline' => (float) $row['deadline'],
        'hint_unlocked' => $row['hint_unlocked'] === true, 'completed' => false,
        'hint_used' => $row['hint_used'],
        'paused_at' => $row['paused_at'] === null ? null : (float) $row['paused_at']
    ];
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
    if (!$quiz || $quiz['completed']) {
        $stmt = $pdo->prepare('DELETE FROM quiz_progress WHERE user_id = :id');
        $stmt->execute(['id' => $_SESSION['player_id']]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO quiz_progress
            (user_id, difficulty, question_index, score, deadline, paused_at, hint_unlocked, hint_used, banana_state, question_ids)
            VALUES (:id, :difficulty, :position, :score, :deadline, :paused, :hint, :used, :banana, :questions)
            ON CONFLICT (user_id) DO UPDATE SET difficulty = EXCLUDED.difficulty,
            question_index = EXCLUDED.question_index, score = EXCLUDED.score,
            deadline = EXCLUDED.deadline, paused_at = EXCLUDED.paused_at, hint_unlocked = EXCLUDED.hint_unlocked,
            question_ids = EXCLUDED.question_ids, hint_used = EXCLUDED.hint_used, banana_state = EXCLUDED.banana_state, updated_at = CURRENT_TIMESTAMP');
        $stmt->execute([
            'id' => $_SESSION['player_id'], 'difficulty' => $quiz['difficulty'],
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
