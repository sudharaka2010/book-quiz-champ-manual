<?php

require_once __DIR__ . '/profile.php';

function leaderboardCategories(): array
{
    return ['overall_points' => 'Overall', 'passed_rounds' => 'Passed Rounds',
        'quiz_passes' => 'Quiz Passes', 'perfect_scores' => 'Perfect Scores',
        'no_hints' => 'No Hints', 'banana_points' => 'Banana Points'];
}

function getLeaderboard(PDO $pdo, string $category = 'overall_points', int $limit = 0): array
{
    // Only a whitelisted column name may be used in ORDER BY.
    if (!array_key_exists($category, leaderboardCategories())) $category = 'overall_points';
    $roundResults = quizRoundResultsSql();
    $sql = "WITH round_results AS ($roundResults), round_outcomes AS (
        SELECT user_id, round_no FROM round_results
        GROUP BY user_id, round_no
        HAVING COUNT(*) = 3 AND BOOL_AND(resolved_status IN ('passed', 'bonus_passed'))
    ), round_totals AS (
        SELECT user_id, COUNT(*) AS passed_rounds FROM round_outcomes GROUP BY user_id
    ), result_counts AS (
        SELECT user_id, COUNT(*) AS completed,
            COUNT(*) FILTER (WHERE score >= 3) AS normal_passes,
            COUNT(*) FILTER (WHERE result_status = 'bonus_passed') AS bonus_passes,
            COUNT(*) FILTER (WHERE score = 4) AS perfect_scores,
            COUNT(*) FILTER (WHERE score >= 3 AND hint_used IS FALSE) AS no_hints,
            COUNT(*) FILTER (WHERE difficulty = 'easy' AND (score >= 3 OR result_status = 'bonus_passed')) AS easy_passed,
            COUNT(*) FILTER (WHERE difficulty = 'medium' AND (score >= 3 OR result_status = 'bonus_passed')) AS medium_passed,
            COUNT(*) FILTER (WHERE difficulty = 'hard' AND (score >= 3 OR result_status = 'bonus_passed')) AS hard_passed
        FROM quiz_results GROUP BY user_id
    ), reward_totals AS (
        SELECT user_id, SUM(points) AS banana_points FROM banana_rewards GROUP BY user_id
    ), player_totals AS (
        SELECT u.id, u.name, u.profile_image,
            COALESCE(r.normal_passes, 0) AS normal_passes,
            COALESCE(r.bonus_passes, 0) AS bonus_passes,
            COALESCE(r.normal_passes + r.bonus_passes, 0) AS quiz_passes,
            COALESCE(r.perfect_scores, 0) AS perfect_scores,
            COALESCE(r.no_hints, 0) AS no_hints,
            COALESCE(rt.passed_rounds, 0) AS passed_rounds,
            COALESCE(b.banana_points, 0) AS banana_points
        FROM users u LEFT JOIN result_counts r ON r.user_id = u.id
        LEFT JOIN reward_totals b ON b.user_id = u.id
        LEFT JOIN round_totals rt ON rt.user_id = u.id
        WHERE u.email_verified = TRUE AND (COALESCE(r.completed, 0) > 0 OR COALESCE(b.banana_points, 0) > 0)
    ), rankings AS (
        SELECT *, normal_passes * 10 + bonus_passes * 5 + perfect_scores * 5
            + no_hints * 5 + passed_rounds * 20 AS overall_points FROM player_totals
    ) SELECT * FROM rankings ORDER BY {$category} DESC, passed_rounds DESC, perfect_scores DESC, id ASC";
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
