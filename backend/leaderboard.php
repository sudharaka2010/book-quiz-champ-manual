<?php

require_once __DIR__ . '/profile.php';

function leaderboardCategories(): array
{
    return ['overall_points' => 'Overall', 'completed_levels' => 'Completed Levels',
        'quiz_passes' => 'Quiz Passes', 'perfect_scores' => 'Perfect Scores',
        'no_hints' => 'No Hints', 'banana_points' => 'Banana Points'];
}

function getLeaderboard(PDO $pdo, string $category = 'overall_points', int $limit = 0): array
{
    // Only a whitelisted column name may be used in ORDER BY.
    if (!array_key_exists($category, leaderboardCategories())) $category = 'overall_points';
    $officialResults = officialQuizResultsSql();
    $sql = "WITH official_results AS ($officialResults), game_totals AS (
        SELECT user_id, game_id, COUNT(*) AS completed_levels, SUM(overall_points) AS overall_points,
            COUNT(*) FILTER (WHERE resolved_status IN ('passed', 'bonus_passed')) AS quiz_passes,
            COUNT(*) FILTER (WHERE score = 4) AS perfect_scores,
            COUNT(*) FILTER (WHERE resolved_status = 'passed' AND hint_used IS FALSE) AS no_hints
        FROM official_results GROUP BY user_id, game_id HAVING COUNT(*) = 3
    ), result_counts AS (
        SELECT DISTINCT ON (user_id) * FROM game_totals
        ORDER BY user_id, overall_points DESC, perfect_scores DESC, game_id ASC
    ), reward_totals AS (
        SELECT user_id, SUM(points) AS banana_points FROM banana_rewards GROUP BY user_id
    ) SELECT u.id, u.name, u.profile_image,
        COALESCE(r.completed_levels, 0) AS completed_levels,
        COALESCE(r.overall_points, 0) AS overall_points,
        COALESCE(r.quiz_passes, 0) AS quiz_passes,
        COALESCE(r.perfect_scores, 0) AS perfect_scores,
        COALESCE(r.no_hints, 0) AS no_hints,
        COALESCE(b.banana_points, 0) AS banana_points
        FROM users u LEFT JOIN result_counts r ON r.user_id = u.id
        LEFT JOIN reward_totals b ON b.user_id = u.id
        WHERE u.email_verified = TRUE
            AND (r.completed_levels > 0 OR b.banana_points > 0)
        ORDER BY {$category} DESC, completed_levels DESC, perfect_scores DESC, u.id ASC";
    if ($limit > 0) $sql .= ' LIMIT :limit';
    $stmt = $pdo->prepare($sql);
    if ($limit > 0) $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function leaderboardImagePath(?string $filename): ?string
{
    if (!$filename || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename)) return null;
    $path = profileImageDirectory() . '/' . $filename;
    return is_file($path) ? $path : null;
}

function leaderboardAvatar(array $player): void
{
    if (leaderboardImagePath($player['profile_image'])) {
        echo '<img class="profile-avatar" src="../backend/leaderboard.php?action=image&amp;player='
            . (int) $player['id'] . '" alt="Player profile picture" loading="lazy">';
    } else {
        echo '<span class="profile-avatar default-avatar" role="img" aria-label="Default avatar">&#128100;</span>';
    }
}

// This endpoint serves public avatar images only; all editing stays in profile.php.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
header('Cache-Control: no-store');
if (!isLoggedIn()) { http_response_code(401); exit('Please log in first.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || ($_GET['action'] ?? '') !== 'image') {
    http_response_code(404); exit;
}
$playerId = $_GET['player'] ?? '';
if (!is_string($playerId) || !ctype_digit($playerId) || (int) $playerId < 1) {
    http_response_code(404); exit;
}
try {
    require __DIR__ . '/config.php';
    getPlayerProfile($pdo);
    $stmt = $pdo->prepare('SELECT profile_image FROM users WHERE id = :id AND email_verified = TRUE');
    $stmt->execute(['id' => (int) $playerId]);
    $filename = $stmt->fetchColumn();
    $path = leaderboardImagePath(is_string($filename) ? $filename : null);
    if (!$path) { http_response_code(404); exit; }
    $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    header('Content-Type: ' . $types[pathinfo($path, PATHINFO_EXTENSION)]);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'");
    readfile($path);
} catch (Throwable $e) {
    http_response_code(503);
    exit('Profile image unavailable.');
}
