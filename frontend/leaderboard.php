<?php
require __DIR__ . '/../backend/leaderboard.php';
header('Cache-Control: no-store');
if (!isLoggedIn()) { header('Location: login.html'); exit; }
function escapeLeaderboard(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$categories = leaderboardCategories();
$medals = ['&#129351;', '&#129352;', '&#129353;'];
$category = $_GET['category'] ?? 'overall_points';
if (!is_string($category) || !array_key_exists($category, $categories)) $category = 'overall_points';
try {
    require __DIR__ . '/../backend/config.php';
    getPlayerProfile($pdo);
    $rankings = getLeaderboard($pdo, $category);
} catch (Throwable $e) {
    http_response_code(503);
    exit('Leaderboard unavailable. Check the database connection and required quiz-results migration.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - Book Quiz Champ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="container leaderboard-container">
    <h1 class="game-brand"><img class="game-logo" src="images/book-quiz-logo.png" alt="Book Quiz Champ"></h1>
    <h2>Leaderboard</h2>
    <form id="leaderboardFilter" class="leaderboard-filter" method="get">
        <label for="rankingCategory">Rank by</label>
        <select id="rankingCategory" name="category">
            <?php foreach ($categories as $value => $label): ?>
                <option value="<?= $value ?>" <?= $category === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Show Rankings</button>
    </form>
    <?php if (!$rankings): ?>
        <p class="leaderboard-empty">No players on the leaderboard yet. Complete a game or earn Banana points to join!</p>
    <?php else: ?>
        <section class="leaderboard-podium" aria-label="Top three players by <?= escapeLeaderboard($categories[$category]) ?>">
            <?php foreach (array_slice($rankings, 0, 3) as $index => $player): ?>
                <article class="podium-card rank-<?= $index + 1 ?>">
                    <strong><span aria-hidden="true"><?= $medals[$index] ?></span> Rank <?= $index + 1 ?></strong>
                    <?php leaderboardAvatar($player); ?>
                    <h3><?= escapeLeaderboard($player['name']) ?></h3>
                    <p><?= escapeLeaderboard(playerDisplayId((int) $player['id'])) ?></p>
                    <strong class="podium-score"><?= (int) $player[$category] ?><small><?= $category === 'overall_points' ? 'points' : escapeLeaderboard($categories[$category]) ?></small></strong>
                </article>
            <?php endforeach; ?>
        </section>
        <div class="leaderboard-scroll" role="region" aria-label="Player rankings" tabindex="0">
            <table class="leaderboard-table">
                <caption><?= escapeLeaderboard($categories[$category]) ?> Rankings</caption>
                <thead><tr><th scope="col">Rank</th><th scope="col">Player</th><th scope="col"><?= escapeLeaderboard($categories[$category]) ?></th></tr></thead>
                <tbody><?php foreach ($rankings as $index => $player): ?>
                    <tr <?= (int) $player['id'] === $_SESSION['player_id'] ? 'class="current-player" aria-current="true"' : '' ?>>
                        <td><?php if ($index < 3): ?><span aria-hidden="true"><?= $medals[$index] ?></span> <?php endif; ?><span class="visually-hidden">Rank </span><?= $index + 1 ?></td>
                        <td><div class="leaderboard-player"><?php leaderboardAvatar($player); ?><div><strong><?= escapeLeaderboard($player['name']) ?></strong><?php if ((int) $player['id'] === $_SESSION['player_id']): ?> <span class="you-label">You</span><?php endif; ?><small><?= escapeLeaderboard(playerDisplayId((int) $player['id'])) ?></small></div></div></td>
                        <td><?= (int) $player[$category] ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
    <?php endif; ?>
    <details class="leaderboard-rules">
        <summary>How rankings work</summary>
        <p>Easy / Medium / Hard award 10 / 15 / 20 points for normal passes or 5 / 8 / 10 for bonus passes; failures earn 0.</p>
        <p>Normal passes earn 5 extra points for a perfect score and 5 for passing without hints. Bonus passes earn no extra points.</p>
        <p>Each difficulty counts once per game. Competitive statistics use your highest-scoring completed game (all three difficulties resolved); equal game scores prefer more perfect scores, then the earlier game. Banana Points are lifetime rewards. Player ties use completed levels, then perfect scores, then numeric Player ID.</p>
    </details>
    <a class="quiz-link" href="dashboard.php">Back to Dashboard</a>
</main>
<script>
    document.getElementById('rankingCategory').addEventListener('change', () => {
        document.getElementById('leaderboardFilter').requestSubmit();
    });
</script>
</body>
</html>
