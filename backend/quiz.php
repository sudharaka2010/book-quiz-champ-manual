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
            if ($status < 400) saveQuizProgress($pdo);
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
        'hint' => !empty($quiz['hint_unlocked']) ? $item['hint'] : null,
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
    loadQuizProgress($pdo);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    sendResponse(503, ['message' => 'Saved quizzes are unavailable. Check the profile/progress database migration.']);
}

// Advance only the displayed round; the player lock serializes duplicate requests.
if ($action === 'next_round' && $method === 'POST') {
    $data = readJson();
    if (!is_int($data->current_round ?? null) || $data->current_round < 1) {
        sendResponse(422, ['message' => 'Invalid round number.']);
    }
    if ((!empty($_SESSION['quiz']) && !$_SESSION['quiz']['completed']) || pendingBonus($pdo)) {
        sendResponse(409, ['message' => 'Finish your current quiz or Banana Bonus Challenge first.']);
    }
    $round = getQuizRoundState($pdo, (int) $_SESSION['player_id']);
    if ($data->current_round !== $round['current']) {
        sendResponse(409, ['message' => 'Your round has already changed. Refresh the Dashboard.']);
    }
    if (!$round['complete']) {
        sendResponse(409, ['message' => 'Complete all three difficulties before starting the next round.']);
    }
    $stmt = $pdo->prepare('UPDATE users SET current_round = current_round + 1
        WHERE id = :id AND current_round = :round');
    $stmt->execute(['id' => $_SESSION['player_id'], 'round' => $round['current']]);
    if ($stmt->rowCount() !== 1) {
        sendResponse(409, ['message' => 'Your round has already changed. Refresh the Dashboard.']);
    }
    sendResponse(200, ['message' => 'Next round started. Choose a difficulty.',
        'current_round' => $round['current'] + 1]);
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

    // loadQuizProgress holds the player's lock until this request commits.
    $round = getQuizRoundState($pdo, (int) $_SESSION['player_id']);
    if ($round['complete']) {
        sendResponse(409, ['message' => 'Round ' . $round['current']
            . ' is completed. Click Start Round ' . ($round['current'] + 1) . ' on the Dashboard first.']);
    }
    if (in_array($difficulty, $round['completed'], true)) {
        sendResponse(409, ['message' => ucfirst($difficulty) . ' is already completed in Round '
            . $round['current'] . '. Complete the remaining difficulties first.']);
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

    $_SESSION['quiz'] = [
        'question_ids' => $selectedIds,
        'difficulty' => $difficulty,
        'index' => 0,
        'score' => 0,
        'deadline' => microtime(true) + 45,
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
        $_SESSION['quiz']['deadline'] += max(0, $now - $quiz['paused_at']);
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

    // PHP checks the real deadline, not the browser timer.
    $expired = microtime(true) > $quiz['deadline'];

    $correct = !$expired &&
               $answer !== null &&
               $answer === $item['answer'];

    $newScore = $quiz['score'] + ($correct ? 1 : 0);
    $nextIndex = $quiz['index'] + 1;

    // FINAL QUESTION: save the result once.
    if ($nextIndex === 4) {

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO quiz_results
                 (user_id, difficulty, score, result_status, hint_used)
                 VALUES (:user_id, :difficulty, :score, :status, :used) RETURNING *'
            );

            $stmt->execute([
                'user_id' => $_SESSION['player_id'],
                'difficulty' => $quiz['difficulty'],
                'score' => $newScore,
                'status' => $newScore >= 3 ? 'passed' : ($newScore === 2 ? 'bonus_pending' : 'not_passed'),
                'used' => isset($quiz['hint_used']) ? ($quiz['hint_used'] ? 'true' : 'false') : null
            ]);
            $savedResult = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (Throwable $e) {
            error_log($e->getMessage());

            sendResponse(500, [
                'message' => 'Could not save your result.'
            ]);
        }

        $_SESSION['quiz']['score'] = $newScore;
        $_SESSION['quiz']['index'] = 4;
        $_SESSION['quiz']['completed'] = true;
        unset($_SESSION['banana'], $_SESSION['quiz']['hint_unlocked']);

        sendResponse(200, publicQuizResult($savedResult) + [
            'correct' => $correct,
            'expired' => $expired
        ]);
    }

    // Move to the next question.
    unset($_SESSION['banana'], $_SESSION['quiz']['hint_unlocked']);
    $_SESSION['quiz']['score'] = $newScore;
    $_SESSION['quiz']['index'] = $nextIndex;
    $_SESSION['quiz']['deadline'] = microtime(true) + 45;

    sendResponse(200, [
        'completed' => false,
        'correct' => $correct,
        'expired' => $expired,
        'score' => $newScore,
        'question' => currentQuestion(
            $_SESSION['quiz'],
            $questions
        )
    ]);
}

// GET FINAL RESULT
if ($action === 'result' && $method === 'GET') {
    $resultId = $_GET['result_id'] ?? null;
    if ($resultId !== null && (!ctype_digit($resultId) || (int) $resultId < 1)) {
        sendResponse(422, ['message' => 'Invalid result.']);
    }
    $stmt = $pdo->prepare('SELECT * FROM quiz_results WHERE user_id = :id'
        . ($resultId !== null ? ' AND id = :result' : '')
        . ' ORDER BY completed_at DESC NULLS LAST, id DESC LIMIT 1');
    $args = ['id' => $_SESSION['player_id']];
    if ($resultId !== null) $args['result'] = (int) $resultId;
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
