<?php
require __DIR__ . '/../backend/profile.php';
header('Cache-Control: no-store');
if (!isLoggedIn()) { header('Location: login.html'); exit; }
function escapeProfile(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
try {
    require __DIR__ . '/../backend/config.php';
    $player = getPlayerProfile($pdo);
} catch (Throwable $e) {
    http_response_code(503);
    exit('Profile unavailable. Apply database/profile_progress.sql in pgAdmin, then reload.');
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$message = $_SESSION['profile_message'] ?? '';
unset($_SESSION['profile_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Profile - Book Quiz Champ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="container profile-container">
    <h1 class="game-brand"><img class="game-logo" src="images/book-quiz-logo.png" alt="Book Quiz Champ"></h1>
    <h2>Player Profile</h2>
    <?php if ($player['profile_image']): ?>
        <img class="profile-avatar" src="../backend/profile.php?action=image" alt="Your profile picture">
    <?php else: ?>
        <div class="profile-avatar default-avatar" role="img" aria-label="Default avatar">&#128100;</div>
    <?php endif; ?>
    <p><strong>Player ID:</strong> <?= escapeProfile(playerDisplayId((int) $player['id'])) ?></p>
    <p class="profile-email"><strong>Verified email:</strong> <?= escapeProfile($player['email']) ?></p>
    <p><strong>Joined:</strong> <?= escapeProfile(date('d M Y', strtotime($player['created_at']))) ?></p>
    <form action="../backend/profile.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= escapeProfile($_SESSION['csrf']) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
        <label for="profileName">Full Name</label>
        <input id="profileName" name="name" value="<?= escapeProfile($player['name']) ?>" required maxlength="100">
        <label for="profileImage">Profile picture (JPG, PNG or WebP; up to 2 MB)</label>
        <input id="profileImage" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp">
        <button type="submit">Save Profile</button>
    </form>
    <p id="message" role="status" aria-live="polite"><?= escapeProfile($message) ?></p>
    <a class="back-link" href="dashboard.php">Back to Dashboard</a>
</main>
</body>
</html>
