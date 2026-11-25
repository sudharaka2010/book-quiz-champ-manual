<?php
/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

require_once __DIR__ . '/session.php';
startPlayerSession();

function profileImageDirectory(): string
{
    // Outside the application's public directory: uploads cannot run as scripts.
    return dirname(__DIR__, 2) . '/book-quiz-profile-images';
}

function playerDisplayId(int $id): string
{
    return 'BQC-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function getPlayerProfile(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT id, name, email, email_verified, created_at, profile_image
        FROM users WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $player = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$player || $player['email_verified'] !== true) {
        throw new RuntimeException('Please log in with a verified account.');
    }
    return $player;
}

// These helpers can also be included by the profile and dashboard pages.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;

require __DIR__ . '/pages.php';
$status = 200;

try {
    require __DIR__ . '/config.php';
    $player = getPlayerProfile($pdo);
    if (($_GET['action'] ?? '') === 'image' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $filename = $player['profile_image'] ?? '';
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename)) {
            http_response_code(404);
            exit;
        }
        $path = profileImageDirectory() . '/' . $filename;
        if (!is_file($path)) {
            http_response_code(404);
            exit;
        }
        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        header('Content-Type: ' . $types[pathinfo($filename, PATHINFO_EXTENSION)]);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'");
        header('Content-Disposition: inline; filename="avatar.' . pathinfo($filename, PATHINFO_EXTENSION) . '"');
        readfile($path);
        exit;
    }
    if (($_GET['action'] ?? '') === 'data' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $message = $_SESSION['profile_message'] ?? '';
        unset($_SESSION['profile_message']);
        pageResponse(200, ['player' => pagePlayer($player) + [
            'email' => $player['email'], 'email_verified' => $player['email_verified'],
            'joined' => date('d M Y', strtotime($player['created_at']))
        ], 'csrf' => $_SESSION['csrf'], 'message' => $message]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        pageResponse(405, ['message' => 'POST request required.']);
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        pageResponse(403, ['message' => 'Invalid security token. Reload the profile page.']);
    }
    $name = $_POST['name'] ?? '';
    if (!is_string($name) || trim($name) === '' || strlen(trim($name)) > 100) {
        throw new InvalidArgumentException('Enter a full name of up to 100 bytes.');
    }
    $filename = null;
    $upload = $_FILES['profile_image'] ?? null;
    if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (!is_int($upload['error'] ?? null) || $upload['error'] !== UPLOAD_ERR_OK ||
            !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name']) ||
            filesize($upload['tmp_name']) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('Choose a JPG, PNG or WebP image no larger than 2 MB.');
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $image = @getimagesize($upload['tmp_name']);
        if (!isset($types[$mime]) || !$image || ($image['mime'] ?? '') !== $mime ||
            $image[0] < 1 || $image[1] < 1 || $image[0] > 10000 || $image[1] > 10000) {
            throw new InvalidArgumentException('That file is not a supported image.');
        }
        $directory = profileImageDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create image directory.');
        }
        $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__));
        $resolved = realpath($directory);
        if (!$resolved || !$root || str_starts_with(strtolower(rtrim(str_replace('\\', '/', $resolved), '/')) . '/',
            strtolower(rtrim(str_replace('\\', '/', $root), '/')) . '/')) {
            throw new RuntimeException('Profile images must be stored outside the public directory.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . $filename)) {
            throw new RuntimeException('Image could not be saved.');
        }
    }
    // Lock the player row so concurrent picture replacements clean up correctly.
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT profile_image FROM users WHERE id = :id FOR UPDATE');
    $stmt->execute(['id' => $_SESSION['player_id']]);
    $old = $stmt->fetchColumn();
    $stmt = $pdo->prepare('UPDATE users SET name = :name,
        profile_image = COALESCE(:image, profile_image) WHERE id = :id');
    $stmt->execute(['name' => trim($name), 'image' => $filename, 'id' => $_SESSION['player_id']]);
    $pdo->commit();
    $_SESSION['player_name'] = trim($name);
    if ($filename && is_string($old) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $old)) {
        $oldPath = profileImageDirectory() . '/' . $old;
        if (is_file($oldPath)) unlink($oldPath);
    }
    $_SESSION['profile_message'] = 'Profile saved.';
} catch (InvalidArgumentException $e) {
    $status = 422;
    $_SESSION['profile_message'] = $e->getMessage();
} catch (Throwable $e) {
    $status = 503;
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    if (isset($filename) && $filename && isset($directory) && is_file($directory . '/' . $filename)) {
        unlink($directory . '/' . $filename);
    }
    error_log('Book Quiz Champ profile request failed.');
    if (($_GET['action'] ?? '') === 'image') {
        http_response_code(503);
        exit('Profile image unavailable.');
    }
    $_SESSION['profile_message'] = 'Profile could not be saved. Check the database migration and try again.';
}
pageResponse($status, ['message' => $_SESSION['profile_message']]);
