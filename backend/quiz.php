<?php

// Book Quiz Champ - Quiz API
require __DIR__ . '/session.php';

startPlayerSession();

header('Content-Type: application/json');
header('Cache-Control: no-store');

// Only logged-in players can play.
if (!isLoggedIn()) {
    sendResponse(401, ['message' => 'Please log in first.']);
}

$questions = require __DIR__ . '/questions.php';
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Send a JSON response to JavaScript.
function sendResponse(int $status, array $data): void
{
    global $pdo;
    if (isset($pdo) && $pdo->inTransaction()) {
        try {
            if ($status < 400 && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') saveQuizProgress($pdo);
            else $pdo->rollBack();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            unset($_SESSION['quiz'], $_SESSION['banana']);
            $status = 503;
            $data = ['message' => 'Could not save quiz progress. Please retry.'];
        }
    }
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Read JSON sent from JavaScript.
function readJson(): object
{
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '',
        'application/json') !== 0) {
        sendResponse(415, ['message' => 'JSON is required.']);
    }

    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
        sendResponse(413, ['message' => 'Request is too large.']);
    }

    $data = json_decode(file_get_contents('php://input'));

    if (!is_object($data)) {
        sendResponse(400, ['message' => 'Invalid request data.']);
    }

    return $data;
}

// Validate the CSRF token for POST requests.
function checkQuizCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $saved = $_SESSION['csrf'] ?? '';

    if (!is_string($token) ||
        !is_string($saved) ||
        $saved === '' ||
        !hash_equals($saved, $token)) {
        sendResponse(403, ['message' => 'Invalid security token.']);
    }
}

// Return a question without its correct answer.
function currentQuestion(array $quiz, array $questions): array
{
    $index = $quiz['index'];
    $item = selectedQuizQuestion($quiz, $questions);

    return [
        'id' => $item['id'],
        'number' => $index + 1,
        'total' => 4,
        'difficulty' => $quiz['difficulty'],
        'question' => $item['question'],
        'options' => $item['options'],
        'hint' => !empty($quiz['hint_unlocked']) &&
            ($_SESSION['banana']['question_id'] ?? null) === $item['id'] ? $item['hint'] : null,
        'hint_available' => !$quiz['hint_used'] ||
            (!empty($_SESSION['banana']) && $_SESSION['banana']['question_id'] === $item['id'] && !$quiz['hint_unlocked']),
        'paused' => isset($quiz['paused_at']),
        'seconds_left' => quizSecondsLeft($quiz)
    ];
}

// POST requests must include a valid CSRF token.
if ($method === 'POST') {
    checkQuizCsrf();
}

try {
    require __DIR__ . '/config.php';
    // Result reads do not need to restore or save an unfinished quiz.
    if ($action !== 'result') loadQuizProgress($pdo);
} catch (DomainException $e) {
    sendResponse(409, ['message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    sendResponse(503, ['message' => 'Saved quizzes are unavailable. Check the connection and apply the shared timer migration in database/schema.sql.']);
}

// Finalise every unanswered question at the shared deadline, without accepting late marks.
if ($method === 'POST' && in_array($action, ['answer', 'expire', 'pause', 'resume'], true) &&
    isset($_SESSION['quiz']) && !isset($_SESSION['quiz']['paused_at']) &&
    microtime(true) >= $_SESSION['quiz']['deadline']) {
    sendResponse(200, finishQuiz($pdo) + ['correct' => false, 'expired' => true]);
}
if ($action === 'expire' && $method === 'POST') {
    sendResponse(409, ['message' => 'The quiz is not expired.']);
}

// START QUIZ
if ($action === 'start' && $method === 'POST') {

    $data = readJson();
    $difficulty = $data->difficulty ?? null;

    if (!is_string($difficulty) ||
        !isset($questions[$difficulty])) {
        sendResponse(422, ['message' => 'Invalid difficulty.']);
    }

    if (pendingBonus($pdo)) {
        sendResponse(409, ['message' => 'Finish your Banana Bonus Challenge first.']);
    }

    // Do not accidentally reset an unfinished quiz.
    if (isset($_SESSION['quiz']) &&
        !($_SESSION['quiz']['completed'] ?? false)) {
        sendResponse(409, [
            'message' => 'Finish your current quiz first.'
        ]);
    }

    $game = getPlayerGameState($pdo, (int) $_SESSION['player_id']);
    if ($game['complete']) {
        sendResponse(409, ['message' => 'Game Completed! You have finished Easy, Medium and Hard.']);
    }
    if (in_array($difficulty, $game['completed'], true)) {
        sendResponse(409, ['message' => ucfirst($difficulty) . ' is completed and cannot be played again.']);
    }

    // The player lock makes selection, history and progress one atomic update.
    $stmt = $pdo->prepare('SELECT question_history FROM users WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $history = json_decode($stmt->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
    $levelHistory = $history[$difficulty] ?? [];
    // Results from before this migration used the original four questions.
    if (!$levelHistory) {
        $stmt = $pdo->prepare('SELECT 1 FROM quiz_results WHERE user_id = :id AND difficulty = :difficulty LIMIT 1');
        $stmt->execute(['id' => $_SESSION['player_id'], 'difficulty' => $difficulty]);
        if ($stmt->fetchColumn()) {
            $legacy = ['easy' => [1, 2, 3, 4], 'medium' => [5, 6, 7, 8], 'hard' => [9, 10, 11, 12]];
            $levelHistory = ['seen' => $legacy[$difficulty], 'previous' => $legacy[$difficulty]];
        }
    }
    $selectedIds = selectQuizQuestions($questions[$difficulty], $levelHistory);
    $history[$difficulty] = [
        'seen' => array_values(array_unique(array_merge($levelHistory['seen'] ?? [], $selectedIds))),
        'previous' => $selectedIds
    ];
    $stmt = $pdo->prepare('UPDATE users SET question_history = :history WHERE id = :id');
    $stmt->execute(['history' => json_encode($history, JSON_THROW_ON_ERROR), 'id' => $_SESSION['player_id']]);

    // Reset the Banana challenge when starting a new quiz.
    unset($_SESSION['banana']);

    $now = microtime(true);
    $_SESSION['quiz'] = [
        'game_id' => $game['game_id'],
        'question_ids' => $selectedIds,
        'difficulty' => $difficulty,
        'index' => 0,
        'score' => 0,
        'deadline' => $now + 120,
        'timing' => ['game_id' => $game['game_id'], 'started_at' => $now, 'question_started_at' => $now, 'answers' => []],
        'hint_unlocked' => false,
        'paused_at' => null,
        'hint_used' => false,
        'completed' => false
    ];

    sendResponse(200, [
        'message' => 'Quiz started.',
        'question' => currentQuestion(
            $_SESSION['quiz'],
            $questions
        )
    ]);

}

// GET CURRENT QUESTION
if ($action === 'question' && $method === 'GET') {

    if ($bonus = pendingBonus($pdo)) {
        sendResponse(200, publicQuizResult($bonus));
    }

    if (!isset($_SESSION['quiz'])) {
        sendResponse(404, ['message' => 'Start a quiz first.']);
    }

    if ($_SESSION['quiz']['completed']) {
        sendResponse(409, [
            'message' => 'Quiz completed. View your result.'
        ]);
    }

    sendResponse(200, [
        'question' => currentQuestion(
            $_SESSION['quiz'],
            $questions
        )
    ]);
}

// Pause/resume only the current player's active question. Browser time is ignored.
if (in_array($action, ['pause', 'resume'], true) && $method === 'POST') {
    $data = readJson();
    $quiz = $_SESSION['quiz'] ?? null;
    if (!$quiz || $quiz['completed']) {
        sendResponse(409, ['message' => 'No unfinished quiz to pause or resume.']);
    }
    if (($data->question_id ?? null) !== selectedQuizQuestion($quiz, $questions)['id']) {
        sendResponse(409, ['message' => 'This is not the current question.']);
    }
    $now = microtime(true);
    if ($action === 'pause' && !isset($quiz['paused_at'])) {
        if ($quiz['deadline'] <= $now) {
            sendResponse(409, ['message' => 'Time is up.', 'question' => currentQuestion($quiz, $questions)]);
        }
        $_SESSION['quiz']['paused_at'] = $now;
    } elseif ($action === 'resume' && isset($quiz['paused_at'])) {
        $pauseDuration = max(0, $now - $quiz['paused_at']);
        $_SESSION['quiz']['deadline'] += $pauseDuration;
        foreach (['started_at', 'question_started_at'] as $field) {
            if ($_SESSION['quiz']['timing'][$field] !== null) $_SESSION['quiz']['timing'][$field] += $pauseDuration;
        }
        $_SESSION['quiz']['paused_at'] = null;
    }
    sendResponse(200, ['question' => currentQuestion($_SESSION['quiz'], $questions)]);
}

// SUBMIT ANSWER
if ($action === 'answer' && $method === 'POST') {

    if (!isset($_SESSION['quiz'])) {
        sendResponse(404, ['message' => 'Start a quiz first.']);
    }

    $quiz = $_SESSION['quiz'];

    if ($quiz['completed']) {
        sendResponse(409, [
            'message' => 'This quiz is already completed.'
        ]);
    }

    if (isset($quiz['paused_at'])) {
        sendResponse(409, ['message' => 'Resume the quiz before answering.',
            'question' => currentQuestion($quiz, $questions)]);
    }

    $data = readJson();
    $questionId = $data->question_id ?? null;
    $answer = $data->answer ?? null;

    $item = selectedQuizQuestion($quiz, $questions);

    // Prevent old or duplicate question submissions.
    if (!is_int($questionId) || $questionId !== $item['id']) {
        sendResponse(409, [
            'message' => 'This is not the current question.'
        ]);
    }

    // null represents a skipped or timed-out question.
    if ($answer !== null &&
        (!is_int($answer) || $answer < 0 || $answer > 3)) {
        sendResponse(422, ['message' => 'Invalid answer.']);
    }

    $now = microtime(true);
    // Check again after reading/validating the request.
    if ($now >= $quiz['deadline']) {
        sendResponse(200, finishQuiz($pdo) + ['correct' => false, 'expired' => true]);
    }
    $correct = $answer !== null && $answer === $item['answer'];
    $_SESSION['quiz']['score'] += $correct ? 1 : 0;
    recordQuizAnswer($_SESSION['quiz'], $correct ? 'correct' : 'wrong', $now);
    if ($_SESSION['quiz']['index'] === 4) {
        sendResponse(200, finishQuiz($pdo) + ['correct' => $correct, 'expired' => false]);
    }
    // Keep the shared deadline and the consumed hint opportunity between questions.
    sendResponse(200, [
        'completed' => false, 'correct' => $correct, 'expired' => false,
        'score' => $_SESSION['quiz']['score'],
        'question' => currentQuestion($_SESSION['quiz'], $questions)
    ]);
}

// GET FINAL RESULT
if ($action === 'result' && $method === 'GET') {
    $resultId = $_GET['result_id'] ?? null;
    if ($resultId !== null && (!is_string($resultId) || !ctype_digit($resultId) || (int) $resultId < 1)) {
        sendResponse(422, ['message' => 'Invalid result.']);
    }
    $gameId = $_GET['game_id'] ?? null;
    $difficulty = $_GET['difficulty'] ?? null;
    if (($gameId !== null && (!is_string($gameId) || !ctype_digit($gameId) || (int) $gameId < 1)) ||
        ($difficulty !== null && (!is_string($difficulty) || !isset($questions[$difficulty]))) ||
        ($resultId === null && $difficulty === null)) {
        sendResponse(422, ['message' => 'Specify a valid difficulty or result ID and game.']);
    }
    // An explicit result ID identifies a historical result. Otherwise default to this game only.
    $sql = 'SELECT * FROM quiz_results WHERE user_id = :id';
    $args = ['id' => $_SESSION['player_id']];
    if ($resultId !== null) { $sql .= ' AND id = :result'; $args['result'] = (int) $resultId; }
    if ($gameId !== null) { $sql .= ' AND game_id = :game'; $args['game'] = (int) $gameId; }
    elseif ($resultId === null) {
        $sql .= ' AND game_id = (SELECT current_game FROM users WHERE id = :player)';
        $args['player'] = $_SESSION['player_id'];
    }
    if ($difficulty !== null) { $sql .= ' AND difficulty = :difficulty'; $args['difficulty'] = $difficulty; }
    $stmt = $pdo->prepare($sql . ' ORDER BY completed_at DESC NULLS LAST, id DESC LIMIT 1');
    $stmt->execute($args);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$result) {
        sendResponse(404, [
            'message' => 'No completed quiz found.'
        ]);
    }

    sendResponse(200, publicQuizResult($result));
}

sendResponse(404, ['message' => 'Unknown quiz action.']);
