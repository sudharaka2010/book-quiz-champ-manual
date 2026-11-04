
const quizSection = document.getElementById("quizSection");
const resultSection = document.getElementById("resultSection");
const questionText = document.getElementById("questionText");
const optionsBox = document.getElementById("options");
const submitButton = document.getElementById("submitAnswer");
const timerText = document.getElementById("timer");
const progressText = document.getElementById("progress");
const levelText = document.getElementById("level");
const message = document.getElementById("message");

let currentQuestion = null;
let selectedAnswer = null;
let csrfToken = "";
let timer = null;
let deadline = 0;
let busy = false;

// Read the selected difficulty from the page URL.
const params = new URLSearchParams(window.location.search);
const difficulty = params.get("difficulty");

// Request a CSRF token from the PHP session.
async function getToken() {
    const response = await fetch("../backend/auth.php?action=csrf");
    if (!response.ok) throw new Error("Could not load security token.");

    const data = await response.json();
    return data.csrf_token;
}

// Send a request to the PHP Quiz API.
async function api(action, data = null) {
    const settings = {
        method: data === null ? "GET" : "POST"
    };

    if (data !== null) {
        settings.headers = {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken
        };
        settings.body = JSON.stringify(data);
    }

    const response = await fetch(
        `../backend/quiz.php?action=${action}`,
        settings
    );

    const result = await response.json();

    if (response.status === 401) {
        window.location.href = "login.html";
        throw new Error("Please log in first.");
    }

    if (!response.ok) {
        const error = new Error(result.message || "Request failed.");
        error.status = response.status;
        throw error;
    }

    return result;
}

// Display the current question.
function showQuestion(question, feedback = "") {
    clearInterval(timer);

    currentQuestion = question;
    selectedAnswer = null;
    busy = false;

    quizSection.hidden = false;
    resultSection.hidden = true;

    levelText.textContent =
        question.difficulty.toUpperCase() + " Level";

    progressText.textContent =
        `Question ${question.number} of ${question.total}`;

    questionText.textContent = question.question;
    message.textContent = feedback;

    optionsBox.innerHTML = "";
    submitButton.disabled = true;
    submitButton.textContent = "Submit Answer";

    question.options.forEach((option, index) => {
        const button = document.createElement("button");

        button.type = "button";
        button.className = "answer-option";
        button.textContent =
            `${String.fromCharCode(65 + index)}. ${option}`;

        button.addEventListener("click", () => {
            if (busy) return;

            selectedAnswer = index;

            document.querySelectorAll(".answer-option")
                .forEach(item => {
                    item.classList.remove("selected");
                });

            button.classList.add("selected");
            submitButton.disabled = false;
        });

        optionsBox.appendChild(button);
    });

    // Use time remaining from PHP, not a fresh 45 seconds.
    deadline = Date.now() + question.seconds_left * 1000;

    updateTimer();
    timer = setInterval(updateTimer, 250);
}

// Update the visible countdown.
function updateTimer() {
    const seconds = Math.max(
        0,
        Math.ceil((deadline - Date.now()) / 1000)
    );

    timerText.textContent =
        "00:" + String(seconds).padStart(2, "0");

    if (seconds === 0) {
        clearInterval(timer);

        if (!busy) {
            submitAnswer(null);
        }
    }
}

// Submit the selected answer to PHP.
async function submitAnswer(answer) {
    if (busy || !currentQuestion) return;

    busy = true;
    clearInterval(timer);
    submitButton.disabled = true;

    document.querySelectorAll(".answer-option")
        .forEach(button => button.disabled = true);

    message.textContent = "Checking answer...";

    try {
        const result = await api("answer", {
            question_id: currentQuestion.id,
            answer: answer
        });

        if (result.completed) {
            showResult(result);
            return;
        }

        let feedback = result.expired
            ? "Time is up! Moving to the next question."
            : result.correct
                ? "Correct answer!"
                : "Wrong answer!";

        showQuestion(result.question, feedback);

    } catch (error) {
        message.textContent = error.message;

        // Let the player retry if the request failed.
        busy = false;
        submitButton.disabled = false;
        submitButton.textContent = "Retry Submission";

        if (Date.now() >= deadline) {
            selectedAnswer = null;
        }
    }
}

// Display final results from the server.
function showResult(result) {
    clearInterval(timer);
    currentQuestion = null;

    quizSection.hidden = true;
    resultSection.hidden = false;

    document.getElementById("finalScore").textContent =
        `${result.score} / ${result.total}`;

    document.getElementById("resultMessage").textContent =
        result.passed
            ? "Congratulations! You passed the quiz."
            : "Good try! You can practise and try again.";

    message.textContent = "";
}

// Button event: submit the selected answer.
submitButton.addEventListener("click", () => {
    if (Date.now() >= deadline) {
        submitAnswer(null);
    } else {
        submitAnswer(selectedAnswer);
    }
});

// Start or recover a quiz session.
async function startQuiz() {
    if (!["easy", "medium", "hard"].includes(difficulty)) {
        message.textContent = "Please choose a difficulty.";
        quizSection.hidden = true;
        return;
    }

    try {
        csrfToken = await getToken();

        try {
            const result = await api("start", { difficulty });
            showQuestion(result.question);
        } catch (error) {
            if (error.status !== 409) throw error;

            // An unfinished quiz already exists: resume it.
            const result = await api("question");
            showQuestion(result.question);
            message.textContent = "Your previous quiz was resumed.";
        }

    } catch (error) {
        quizSection.hidden = true;
        message.textContent = error.message;
    }
}

startQuiz();
