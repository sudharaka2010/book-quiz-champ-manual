
<?php

require __DIR__ . '/session.php';

startPlayerSession();

header('Content-Type: application/json');
header('Cache-Control: no-store');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function reply(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['message' => $message]);
    exit;
}

function readInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {
        reply(415, 'JSON is required.');
    }

    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
        reply(413, 'Request is too large.');
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data) || array_is_list($data)) {
        reply(400, 'Invalid request data.');
    }

    return $data;
}

function checkCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $saved = $_SESSION['csrf'] ?? '';

    if (!is_string($token) || $saved === '' ||
        !hash_equals($saved, $token)) {
        reply(403, 'Invalid request token.');
    }
}

// Generate a CSRF token.
if ($action === 'csrf' && $method === 'GET') {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    echo json_encode(['csrf_token' => $_SESSION['csrf']]);
    exit;
}

// Remaining actions must use POST.
if ($method !== 'POST' ||
    !in_array($action, ['register', 'login', 'logout'], true)) {
    reply(404, 'Unknown request.');
}


checkCsrf();

$data = $action === 'logout' ? [] : readInput();


// REGISTER
if ($action === 'register') {
    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (!is_string($name) || !is_string($email) ||
        !is_string($password)) {
        reply(422, 'Invalid registration details.');
    }

    $name = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || strlen($name) > 100 ||
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 12 ||
        strlen($password) > 72) {
        reply(422, 'Please check your registration details.');
    }

    try {
        require __DIR__ . '/config.php';

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash)
             VALUES (:name, :email, :password)'
        );

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hash
        ]);

        reply(201, 'Registration successful. You can now log in.');

    } catch (PDOException $e) {
        if ($e->getCode() === '23505') {
            reply(409, 'This email is already registered.');
        }

        error_log($e->getMessage());
        reply(500, 'Registration is unavailable.');

    } catch (Throwable $e) {
        error_log($e->getMessage());
        reply(500, 'Registration is unavailable.');
    }
}

// LOGIN
if ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (!is_string($email) || !is_string($password) ||
        strlen($email) > 150 ||
        !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        reply(422, 'Please enter valid login details.');
    }

    $email = strtolower(trim($email));

    // Basic session-based limit for local development.
    if (($_SESSION['login_window'] ?? 0) < time() - 900) {
        $_SESSION['login_window'] = time();
        $_SESSION['login_failures'] = 0;
    }

    if ($_SESSION['login_failures'] >= 5) {
        reply(429, 'Too many attempts. Try again later.');
    }

    try {
        require __DIR__ . '/config.php';

        $stmt = $pdo->prepare(
            'SELECT id, name, password_hash
             FROM users
             WHERE email = :email'
        );

        $stmt->execute(['email' => $email]);
        $player = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$player ||
            !password_verify($password, $player['password_hash'])) {
            $_SESSION['login_failures']++;
            reply(401, 'Invalid email or password.');
        }

        // Create a fresh session after successful login.
        $_SESSION = [];
        session_regenerate_id(true);

        $_SESSION['player_id'] = (int) $player['id'];
        $_SESSION['player_name'] = $player['name'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        reply(200, 'Login successful.');

    } catch (Throwable $e) {
        error_log($e->getMessage());
        reply(500, 'Login is temporarily unavailable.');
    }
}

// LOGOUT
if ($action === 'logout') {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite']
        ]);
    }

    session_destroy();
    reply(200, 'Logged out successfully.');
}
