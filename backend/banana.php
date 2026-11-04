<?php

// Book Quiz Champ - Banana API
require __DIR__ . '/session.php';

startPlayerSession();

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(int $status, array $data): void
{
    global $pdo;
    if (isset($_SESSION['quiz']['deadline']) && empty($_SESSION['quiz']['completed'])) {
        $data['seconds_left'] = quizSecondsLeft($_SESSION['quiz']);
        $data['paused'] = isset($_SESSION['quiz']['paused_at']);
    }
    if (isset($pdo) && $pdo->inTransaction()) {
        try {
            if ($status < 400) saveQuizProgress($pdo);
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
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    respond(503, ['message' => 'Saved quizzes are unavailable. Check the profile/progress database migration.']);
}

// Bind every challenge to the active, unexpired IT question.
$quiz = $_SESSION['quiz'] ?? null;
if (!$quiz || $quiz['completed']) {
    respond(403, ['message' => 'Start an IT quiz question first.']);
}
if (isset($quiz['paused_at'])) {
    respond(409, ['message' => 'Resume the quiz before using Banana hints.']);
}
$questions = require __DIR__ . '/questions.php';
$item = $questions[$quiz['difficulty']][$quiz['index']];
if (!is_int($data->question_id ?? null) || $data->question_id !== $item['id']) {
    respond(409, ['message' => 'This is not the current question.']);
}
if (microtime(true) >= $quiz['deadline']) {
    respond(409, ['message' => 'This IT question has expired.']);
}
if (isset($_SESSION['banana']) && $_SESSION['banana']['question_id'] !== $item['id']) {
    unset($_SESSION['banana']);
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
    if (!function_exists('curl_init')) {
        respond(503, ['message' => 'Banana API is unavailable. Continue the IT quiz.']);
    }

    $url = 'https://marcconrad.com/uob/banana/api.php?out=json';

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($response === false || $httpCode !== 200) {
        respond(503, [
            'message' => 'Banana API is unavailable.'
        ]);
    }

    $puzzle = json_decode($response, true);

    if (!is_array($puzzle) ||
        !isset($puzzle['question'], $puzzle['solution']) ||
        !is_string($puzzle['question']) ||
        !is_int($puzzle['solution']) ||
        $puzzle['solution'] < 0 ||
        $puzzle['solution'] > 9) {
        respond(502, [
            'message' => 'Invalid Banana API response.'
        ]);
    }

    // Accept only puzzle images from the expected source.
    $parts = parse_url($puzzle['question']);

    if (!$parts ||
        ($parts['scheme'] ?? '') !== 'https' ||
        ($parts['host'] ?? '') !== 'www.sanfoh.com' ||
        !preg_match(
            '~^/uob/banana/data/[a-zA-Z0-9_-]+\.png$~',
            $parts['path'] ?? ''
        ) ||
        isset($parts['user']) || isset($parts['pass']) ||
        isset($parts['port']) || isset($parts['query']) ||
        isset($parts['fragment'])) {
        respond(502, [
            'message' => 'Invalid puzzle image URL.'
        ]);
    }

    if (microtime(true) >= $quiz['deadline']) {
        respond(409, ['message' => 'This IT question has expired.']);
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
    } else {
        // Incorrect answers can be retried while the IT question is active.
        $_SESSION['banana']['attempted'] = false;
        $_SESSION['quiz']['deadline'] -= 10;
        $_SESSION['banana']['submission_token'] = bin2hex(random_bytes(16));
    }

    respond(200, [
        'hint' => $correct ? $item['hint'] : null,
        'correct' => $correct,
        'submission_token' => $_SESSION['banana']['submission_token'],
        'message' => $correct
            ? 'Correct! Hint unlocked and 10 Banana points earned.'
            : 'Incorrect Banana answer — 10 seconds deducted.'
    ]);
}

respond(404, ['message' => 'Unknown action.']);
