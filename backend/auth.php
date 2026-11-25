<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

require __DIR__ . '/session.php';

startPlayerSession();

header('Content-Type: application/json');
header('Cache-Control: no-store');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function reply(int $status, string $message, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(['message' => $message] + $extra);
    exit;
}

function readInput(): array
{
    $contentType = trim($_SERVER['CONTENT_TYPE'] ?? '');

    if (!preg_match('/^application\/json(?:\s*;\s*[a-z0-9!#$%&\'*+.^_`|~-]+\s*=\s*(?:[a-z0-9!#$%&\'*+.^_`|~-]+|"[^"\\\\]*"))?(?:\s*;\s*[a-z0-9!#$%&\'*+.^_`|~-]+\s*=\s*(?:[a-z0-9!#$%&\'*+.^_`|~-]+|"[^"\\\\]*"))*\s*$/i', $contentType)) {
        reply(415, 'JSON is required.');
    }

    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
        reply(413, 'Request is too large.');
    }

    $input = file_get_contents('php://input', false, null, 0, 4097);

    if ($input === false || strlen($input) > 4096) {
        reply(413, 'Request is too large.');
    }

    $data = json_decode($input, true);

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
    !in_array($action, ['register', 'login', 'logout', 'send_otp', 'verify_otp', 'login_send_otp', 'login_verify_otp'], true)) {
    reply(404, 'Unknown request.');
}


checkCsrf();

$data = $action === 'logout' ? [] : readInput();


// Registration and login share one session-based OTP and the same limits.
$loginOtp = in_array($action, ['login_send_otp', 'login_verify_otp'], true);
if (in_array($action, ['send_otp', 'verify_otp', 'login_send_otp', 'login_verify_otp'], true)) {
    $purpose = $loginOtp ? 'login' : 'register';
    $challenge = $_SESSION['pending_login'] ?? null;
    if ($loginOtp && (!$challenge || $challenge['expires_at'] <= time())) {
        unset($_SESSION['pending_login']);
        reply(403, 'Enter your email and password and click Login again.');
    }
    $email = $data['email'] ?? '';
    if (!is_string($email) || strlen($email) > 150 ||
        !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        reply(422, 'Enter a valid email address.');
    }
    $email = strtolower(trim($email));
    if ($loginOtp && $email !== $challenge['email']) {
        reply(403, 'Enter your email and password and click Login again.');
    }

    if ($action === 'send_otp' || $action === 'login_send_otp') {
        if (($_SESSION['otp_window'] ?? 0) <= time() - 3600) {
            $_SESSION['otp_window'] = time();
            $_SESSION['otp_send_count'] = 0;
        }
        if (($_SESSION['otp_last_sent'] ?? 0) > time() - 60) {
            reply(429, 'Please wait 60 seconds before requesting another code.');
        }
        if ($_SESSION['otp_send_count'] >= 5) {
            reply(429, 'Too many code requests. Please try again in an hour.');
        }
        // A resend invalidates the previous code and verified state, even if SMTP fails.
        unset($_SESSION['pending_email']);
        $_SESSION['otp_last_sent'] = time();
        $_SESSION['otp_send_count']++;
        $code = (string) random_int(100000, 999999);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        require_once __DIR__ . '/mail.php';
        if (!sendVerificationMail($email, $code)) {
            reply(503, 'Email could not be sent. Start Mailpit and try again after 60 seconds.');
        }
        $_SESSION['pending_email'] = [
            'purpose' => $purpose,
            'user_id' => $loginOtp ? $challenge['user_id'] : null,
            'email' => $email,
            'hash' => $hash,
            'expires_at' => time() + 300,
            'attempts' => 0,
            'verified' => false
        ];
        // Send to all valid addresses without checking whether an account exists.
        reply(200, 'Verification code sent. Check Mailpit.');
    }

    $code = $data['code'] ?? '';
    if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code)) {
        reply(422, 'Enter the six-digit code from your email.');
    }
    $pending = $_SESSION['pending_email'] ?? null;
    if (!$pending || ($pending['purpose'] ?? '') !== $purpose ||
        ($loginOtp && $pending['user_id'] !== $challenge['user_id']) ||
        $pending['email'] !== $email || $pending['expires_at'] <= time()) {
        reply(422, 'Code invalid or expired. Request a new code.');
    }
    if ($pending['attempts'] >= 5) {
        reply(429, 'Five incorrect attempts reached. Request a new code.');
    }
    if ($pending['verified']) {
        reply(200, 'Email Verified');
    }
    if (!password_verify($code, $pending['hash'])) {
        $_SESSION['pending_email']['attempts']++;
        reply(422, 'Incorrect code. You have ' . (5 - $_SESSION['pending_email']['attempts']) . ' attempts left.');
    }
    if ($loginOtp) {
        try {
            require __DIR__ . '/config.php';
            // Only the account authenticated by the password may be updated.
            // A changed password invalidates this pending challenge.
            $stmt = $pdo->prepare('UPDATE users SET email_verified = TRUE
                WHERE id = :id AND email = :email AND password_hash = :password_hash');
            $stmt->execute([
                'id' => $challenge['user_id'], 'email' => $challenge['email'],
                'password_hash' => $challenge['password_hash']
            ]);
            if ($stmt->rowCount() !== 1) {
                unset($_SESSION['pending_login'], $_SESSION['pending_email']);
                reply(409, 'Account details changed. Please log in again.');
            }
            unset($_SESSION['pending_login'], $_SESSION['pending_email']);
            reply(200, 'Email Verified. Click Login to continue.');
        } catch (Throwable $e) {
            error_log('Book Quiz Champ login email verification failed.');
            reply(503, 'Verification is unavailable. Please try again.');
        }
    }
    $_SESSION['pending_email']['verified'] = true;
    unset($_SESSION['pending_email']['hash']);
    reply(200, 'Email Verified');
}

// REGISTER
if ($action === 'register') {
    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $confirmPassword = $data['confirmPassword'] ?? '';

    if (!is_string($name) || !is_string($email) ||
        !is_string($password) || !is_string($confirmPassword)) {
        reply(422, 'Invalid registration details.');
    }

    $name = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || strlen($name) > 100 ||
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 12 ||
        strlen($password) > 72 || $password !== $confirmPassword) {
        reply(422, 'Please check your registration details.');
    }

    $pending = $_SESSION['pending_email'] ?? null;
    if (!$pending || ($pending['purpose'] ?? '') !== 'register' ||
        ($pending['verified'] ?? false) !== true || $pending['email'] !== $email ||
        $pending['expires_at'] <= time()) {
        reply(403, 'Verify this email address before registering. Verification lasts five minutes.');
    }

    try {
        require __DIR__ . '/config.php';

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, email_verified)
             VALUES (:name, :email, :password, TRUE)'
        );

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hash
        ]);

        unset($_SESSION['pending_email']);
        reply(201, 'Registration successful. You can now log in.');

    } catch (PDOException $e) {
        if ($e->getCode() === '23505') {
            reply(409, 'Registration could not be completed. Try logging in or use another email.');
        }

        error_log('Book Quiz Champ authentication request failed.');
        reply(500, 'Registration is unavailable.');

    } catch (Throwable $e) {
        error_log('Book Quiz Champ authentication request failed.');
        reply(500, 'Registration is unavailable.');
    }
}

// LOGIN
if ($action === 'login') {
    // Every password submission replaces any previous login challenge.
    unset($_SESSION['pending_login']);
    if (($_SESSION['pending_email']['purpose'] ?? '') === 'login') {
        unset($_SESSION['pending_email']);
    }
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
            'SELECT id, name, password_hash, email_verified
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

        $emailVerified = in_array($player['email_verified'], [true, 't', 'true', 1, '1'], true);

        if (!$emailVerified) {
            unset($_SESSION['player_id'], $_SESSION['player_name'], $_SESSION['email_verified'], $_SESSION['quiz'], $_SESSION['banana']);
            session_regenerate_id(true);
            $_SESSION['pending_login'] = [
                'user_id' => (int) $player['id'], 'email' => $email,
                'password_hash' => $player['password_hash'], 'expires_at' => time() + 900
            ];
            $local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true) &&
                in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            reply(403, 'Please verify your email to continue.', [
                'verification_required' => true, 'local_mailpit' => $local
            ]);
        }

        // Create a fresh session after successful login.
        $_SESSION = [];
        session_regenerate_id(true);

        $_SESSION['player_id'] = (int) $player['id'];
        $_SESSION['player_name'] = $player['name'];
        $_SESSION['email_verified'] = true;
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        reply(200, 'Login successful.');

    } catch (Throwable $e) {
        error_log('Book Quiz Champ authentication request failed.');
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
