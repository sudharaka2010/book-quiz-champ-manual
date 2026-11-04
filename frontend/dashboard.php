<?php

require __DIR__ . '/../backend/session.php';

startPlayerSession();

if (!isLoggedIn()) {
    header('Location: login.html');
    exit;
}

$name = htmlspecialchars(
    $_SESSION['player_name'],
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Book Quiz Champ</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <main class="container">
        <h1>Book Quiz Champ</h1>

        <h2>Welcome,
            <?= $name ?>!
        </h2>

        <p>You have successfully logged in.</p>

        <h3>IT Quiz Book</h3>
        <p>Choose your difficulty to start playing.</p>


        <section class="difficulty-options">
            <a class="quiz-link" href="quiz.html?difficulty=easy">
                Easy
            </a>

            <a class="quiz-link" href="quiz.html?difficulty=medium">
                Medium
            </a>

            <a class="quiz-link" href="quiz.html?difficulty=hard">
                Hard
            </a>
        </section>


        <p>Quiz gameplay will be added in the next feature.</p>

        <button id="logoutButton" type="button">
            Logout
        </button>

        <p id="message" role="status" aria-live="polite"></p>
    </main>

    <script src="js/auth.js"></script>
</body>

</html>