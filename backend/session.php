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
    $_SESSION['quiz'] = [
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
            (user_id, difficulty, question_index, score, deadline, paused_at, hint_unlocked, hint_used, banana_state)
            VALUES (:id, :difficulty, :position, :score, :deadline, :paused, :hint, :used, :banana)
            ON CONFLICT (user_id) DO UPDATE SET difficulty = EXCLUDED.difficulty,
            question_index = EXCLUDED.question_index, score = EXCLUDED.score,
            deadline = EXCLUDED.deadline, paused_at = EXCLUDED.paused_at, hint_unlocked = EXCLUDED.hint_unlocked,
            hint_used = EXCLUDED.hint_used, banana_state = EXCLUDED.banana_state, updated_at = CURRENT_TIMESTAMP');
        $stmt->execute([
            'id' => $_SESSION['player_id'], 'difficulty' => $quiz['difficulty'],
            'position' => $quiz['index'], 'score' => $quiz['score'],
            'deadline' => $quiz['deadline'], 'hint' => !empty($quiz['hint_unlocked']) ? 'true' : 'false',
            'paused' => $quiz['paused_at'] ?? null,
            'used' => isset($quiz['hint_used']) ? ($quiz['hint_used'] ? 'true' : 'false') : null,
            'banana' => isset($_SESSION['banana']) ? json_encode($_SESSION['banana'], JSON_THROW_ON_ERROR) : null
        ]);
    }
    $pdo->commit();
}
