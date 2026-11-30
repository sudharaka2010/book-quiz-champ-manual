<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Project design, game logic and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

// Book Quiz Champ - Banana API
require __DIR__ . '/session.php';

startPlayerSession();

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(int $status, array $data, bool $saveHintRequest = false): void
{
    global $pdo;
    if (isset($_SESSION['quiz']['deadline']) && empty($_SESSION['quiz']['completed'])) {
        $data['seconds_left'] = quizSecondsLeft($_SESSION['quiz']);
        $data['paused'] = isset($_SESSION['quiz']['paused_at']);
        $data['hint_available'] = empty($_SESSION['quiz']['hint_used']) ||
            (($_SESSION['banana']['question_id'] ?? null) ===
                ($_SESSION['quiz']['question_ids'][$_SESSION['quiz']['index']] ?? null) &&
                empty($_SESSION['quiz']['hint_unlocked']));
    }
    if (isset($pdo) && $pdo->inTransaction()) {
        try {
            if ($status < 400 || $saveHintRequest) saveQuizProgress($pdo);
            else $pdo->rollBack();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            unset($_SESSION['quiz'], $_SESSION['banana']);
            $status = 503;
            $data = ['message' => 'Could not save puzzle progress. Please retry.'];
        }
    }
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Both hint and bonus puzzles use the same external service and validation.
function fetchBananaPuzzle(bool $saveHintRequest = false): array
{
    if (!function_exists('curl_init')) {
        respond(503, ['message' => 'Banana API is unavailable. Please try again.'], $saveHintRequest);
    }
    $curl = curl_init('https://marcconrad.com/uob/banana/api.php?out=json');
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]);
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false || $httpCode !== 200) {
        respond(503, ['message' => 'Banana API is unavailable. Please try again.'], $saveHintRequest);
    }
    $puzzle = json_decode($response, true);
    if (!is_array($puzzle) || !is_string($puzzle['question'] ?? null)
        || !is_int($puzzle['solution'] ?? null) || $puzzle['solution'] < 0 || $puzzle['solution'] > 9) {
        respond(502, ['message' => 'Invalid Banana API response. Please retry.'], $saveHintRequest);
    }
    $parts = parse_url($puzzle['question']);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'www.sanfoh.com'
        || !preg_match('~^/uob/banana/data/[a-zA-Z0-9_-]+\\.png$~', $parts['path'] ?? '')
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
        || isset($parts['query']) || isset($parts['fragment'])) {
        respond(502, ['message' => 'Invalid puzzle image URL. Please retry.'], $saveHintRequest);
    }
    return ['question' => $puzzle['question'], 'solution' => $puzzle['solution'],
        'submission_token' => bin2hex(random_bytes(16))];
}

// Only authenticated players can use the challenge.
if (!isLoggedIn()) {
    respond(401, ['message' => 'Please log in first.']);
}

// Only POST requests are allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['message' => 'POST request required.']);
}

// Check CSRF token.
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$saved = $_SESSION['csrf'] ?? '';

if (!is_string($token) || !is_string($saved) ||
    $saved === '' || !hash_equals($saved, $token)) {
    respond(403, ['message' => 'Invalid security token.']);
}

if (stripos($_SERVER['CONTENT_TYPE'] ?? '',
    'application/json') !== 0) {
    respond(415, ['message' => 'JSON is required.']);
}

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
    respond(413, ['message' => 'Request is too large.']);
}

$data = json_decode(file_get_contents('php://input'));

if (!is_object($data)) {
    respond(400, ['message' => 'Invalid request data.']);
}

$action = $_GET['action'] ?? '';

try {
    require __DIR__ . '/config.php';
    loadQuizProgress($pdo);
} catch (DomainException $e) {
    respond(409, ['message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    respond(503, ['message' => 'Saved quizzes are unavailable. Check the connection and apply the shared timer migration in database/schema.sql.']);
}

// Bonus state belongs to a saved 1/4 or 2/4 result, not to the browser session.
if (in_array($action, ['bonus_get', 'bonus_check'], true)) {
    if (!is_int($data->result_id ?? null)) respond(422, ['message' => 'Invalid result.']);
    $stmt = $pdo->prepare('SELECT * FROM quiz_results WHERE id = :result AND user_id = :player FOR UPDATE');
    $stmt->execute(['result' => $data->result_id, 'player' => $_SESSION['player_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$result) respond(404, ['message' => 'Result not found.']);
    if ($result['result_status'] !== 'bonus_pending') {
        respond(200, publicQuizResult($result));
    }
    if (!in_array((int) $result['score'], [1, 2], true) || (int) $result['bonus_attempts'] >= 3) {
        respond(409, ['message' => 'This bonus is not available.']);
    }
    $puzzle = $result['bonus_state'] === null ? null : json_decode($result['bonus_state'], true);
    if ($action === 'bonus_get') {
        if (!$puzzle) {
            $puzzle = fetchBananaPuzzle();
        }
        $stmt = $pdo->prepare('UPDATE quiz_results SET bonus_used = TRUE, bonus_state = :state WHERE id = :id');
        $stmt->execute(['state' => json_encode($puzzle, JSON_THROW_ON_ERROR), 'id' => $result['id']]);
        respond(200, publicQuizResult($result) + ['question' => $puzzle['question'],
            'submission_token' => $puzzle['submission_token']]);
    }
    if (!$puzzle) respond(409, ['message' => 'Start the bonus puzzle first.']);
    if (!is_int($data->answer ?? null) || $data->answer < 0 || $data->answer > 9) {
        respond(422, ['message' => 'Enter a number from 0 to 9.']);
    }
    if (!is_string($data->submission_token ?? null)
        || !hash_equals($puzzle['submission_token'], $data->submission_token)) {
        respond(409, ['message' => 'This attempt was already handled. Reopen the bonus puzzle.']);
    }
    $correct = $data->answer === $puzzle['solution'];
    $result['bonus_attempts'] = (int) $result['bonus_attempts'] + 1;
    $result['result_status'] = $correct ? 'bonus_passed'
        : ($result['bonus_attempts'] >= 3 ? 'not_passed' : 'bonus_pending');
    $puzzle['submission_token'] = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare('UPDATE quiz_results SET bonus_used = TRUE, result_status = :status,
        bonus_attempts = :attempts, bonus_state = :state WHERE id = :id');
    $stmt->execute(['status' => $result['result_status'], 'attempts' => $result['bonus_attempts'],
        'state' => $result['result_status'] === 'bonus_pending' ? json_encode($puzzle) : null,
        'id' => $result['id']]);
    // Bonus qualification never changes the numeric score or awards hint points.
    respond(200, publicQuizResult($result) + ['correct' => $correct,
        'submission_token' => $puzzle['submission_token'],
        'message' => $correct ? 'Bonus Passed! Your quiz score remains ' . $result['score'] . '/4.'
            : ($result['bonus_attempts'] >= 3 ? 'Not Passed. Three attempts used.' : 'Incorrect. Try again.')]);
}

// Bind every hint challenge to the active, unexpired IT question.
$quiz = $_SESSION['quiz'] ?? null;
if (!$quiz || $quiz['completed']) {
    respond(403, ['message' => 'Start an IT quiz question first.']);
}
if (isset($quiz['paused_at'])) {
    respond(409, ['message' => 'Resume the quiz before using Banana hints.']);
}
// External-question lookup adapted with OpenAI Codex assistance.
$item = selectedQuizQuestion($quiz);
if (!is_string($data->question_id ?? null) || $data->question_id !== $item['id']) {
    respond(409, ['message' => 'This is not the current question.']);
}
if (microtime(true) >= $quiz['deadline']) {
    respond(200, finishQuiz($pdo) + ['expired' => true]);
}
if (!empty($quiz['hint_used']) &&
    ($_SESSION['banana']['question_id'] ?? null) !== $item['id']) {
    respond(409, ['message' => 'Your one hint opportunity for this difficulty has already been used.']);
}

// GET A BANANA PUZZLE
if ($action === 'get') {

    if (!empty($_SESSION['quiz']['hint_unlocked'])) {
        respond(200, ['hint' => $item['hint'], 'message' => 'Hint already unlocked.']);
    }
    if (isset($_SESSION['banana'])) {
        // Older saved puzzles receive a token when opened again.
        if (empty($_SESSION['banana']['submission_token'])) {
            $_SESSION['banana']['submission_token'] = bin2hex(random_bytes(16));
        }
        respond(200, [
            'question' => $_SESSION['banana']['question'],
            'submission_token' => $_SESSION['banana']['submission_token']
        ]);
    }
    $_SESSION['quiz']['hint_used'] = true;
    $puzzle = fetchBananaPuzzle(true);

    if (microtime(true) >= $quiz['deadline']) {
        respond(200, finishQuiz($pdo) + ['expired' => true]);
    }

    // Keep the solution on the PHP server.
    $_SESSION['banana'] = [
        'question_id' => $item['id'],
        'question' => $puzzle['question'],
        'solution' => $puzzle['solution'],
        'submission_token' => bin2hex(random_bytes(16)),
        'attempted' => false
    ];

    // Send only the picture to JavaScript.
    respond(200, [
        'question' => $puzzle['question'],
        'submission_token' => $_SESSION['banana']['submission_token'],
        'message' => 'Solve the Banana puzzle.'
    ]);
}

// CHECK THE PLAYER'S ANSWER
if ($action === 'check') {

    if (!isset($_SESSION['banana'])) {
        respond(404, [
            'message' => 'Start a Banana challenge first.'
        ]);
    }

    if (!empty($_SESSION['quiz']['hint_unlocked'])) {
        respond(409, [
            'message' => 'Hint already unlocked. No additional Banana points awarded.'
        ]);
    }

    $answer = $data->answer ?? null;

    if (!is_int($answer) || $answer < 0 || $answer > 9) {
        respond(422, [
            'message' => 'Enter a number from 0 to 9.'
        ]);
    }

    $submissionToken = $data->submission_token ?? '';
    $expectedToken = $_SESSION['banana']['submission_token'] ?? '';
    if (!is_string($submissionToken) || $expectedToken === '' || !hash_equals($expectedToken, $submissionToken)) {
        respond(409, [
            'message' => 'This submission is no longer current. No additional time deducted. Open the puzzle or submit a new attempt.',
            'submission_token' => $expectedToken
        ]);
    }

    $correct = $answer === $_SESSION['banana']['solution'];

    if ($correct) {
        // The player lock is held until respond() saves progress and commits.
        // Reward and unlocked hint either both persist or both roll back.
        try {
            $stmt = $pdo->prepare('INSERT INTO banana_rewards (user_id, points)
                VALUES (:user_id, 10)');
            $stmt->execute(['user_id' => $_SESSION['player_id']]);
        } catch (Throwable $e) {
            respond(503, ['message' => 'Could not save Banana points. Please try again.']);
        }
        $_SESSION['banana']['attempted'] = true;
        $_SESSION['quiz']['hint_unlocked'] = true;
        $_SESSION['quiz']['hint_used'] = true;
    } else {
        // Incorrect answers can be retried while the IT question is active.
        $_SESSION['banana']['attempted'] = false;
        $_SESSION['quiz']['deadline'] = max(microtime(true), $_SESSION['quiz']['deadline'] - 10);
        $_SESSION['banana']['submission_token'] = bin2hex(random_bytes(16));
    }

    if (microtime(true) >= $_SESSION['quiz']['deadline']) {
        respond(200, finishQuiz($pdo) + ['expired' => true]);
    }
    respond(200, [
        'hint' => $correct ? $item['hint'] : null,
        'answer_index' => $correct ? $item['answer'] : null,
        'correct' => $correct,
        'submission_token' => $_SESSION['banana']['submission_token'],
        'message' => $correct
            ? 'Correct! Hint unlocked and 10 Banana points earned.'
            : 'Incorrect Banana answer — 10 seconds deducted.'
    ]);
}

respond(404, ['message' => 'Unknown action.']);
