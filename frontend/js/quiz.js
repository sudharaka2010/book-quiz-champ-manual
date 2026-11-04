
const quizSection = document.getElementById("quizSection");
const resultSection = document.getElementById("resultSection");
const questionText = document.getElementById("questionText");
const optionsBox = document.getElementById("options");
const submitButton = document.getElementById("submitAnswer");
const timerText = document.getElementById("timer");
const progressText = document.getElementById("progress");
const levelText = document.getElementById("level");
const message = document.getElementById("message");

const hintButton = document.getElementById("hintButton");
const hintText = document.getElementById("hintText");
const bananaSection = document.getElementById("bananaSection");
const bananaForm = document.getElementById("bananaForm");
const bananaSubmit = document.getElementById("bananaSubmit");
const bananaMessage = document.getElementById("bananaMessage");
let hintBusy = false;
let questionVersion = 0;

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
async function api(action, data = null, endpoint = "quiz") {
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
        `../backend/${endpoint}.php?action=${action}`,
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

    questionVersion++;
    currentQuestion = question;
    hintBusy = false;
    hintText.textContent = question.hint || "";
    hintButton.disabled = Boolean(question.hint);
    bananaSection.hidden = true;
    bananaMessage.textContent = "";
    bananaForm.reset();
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

    timer = setInterval(updateTimer, 250);
    updateTimer();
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
    hintButton.disabled = true;
    bananaSection.hidden = true;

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
        hintButton.disabled = hintBusy || Boolean(hintText.textContent) || Date.now() >= deadline;

        if (Date.now() >= deadline) {
            selectedAnswer = null;
        }
    }
}

// Display final results from the server.
function showResult(result) {
    clearInterval(timer);
    currentQuestion = null;
    questionVersion++;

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

        // Refreshing a finished quiz should show its result, not start again.
        if (performance.getEntriesByType("navigation")[0]?.type === "reload") {
            try {
                const result = await api("result");
                if (result.difficulty === difficulty) {
                    showResult(result);
                    return;
                }
            } catch (error) {
                if (error.status !== 404) throw error;
            }
        }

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

// Hint requests never pause or reset the IT timer.
async function requestHint(action, details = {}) {
    if (busy || hintBusy || !currentQuestion || Date.now() >= deadline) return;
    const version = questionVersion;
    const questionId = currentQuestion.id;
    hintBusy = true;
    hintButton.disabled = true;
    bananaSubmit.disabled = true;
    bananaMessage.textContent = "Contacting Banana challenge...";
    try {
        const result = await api(action, { question_id: questionId, ...details }, "banana");
        // Ignore a response belonging to a question that has already ended.
        if (version !== questionVersion || busy || Date.now() >= deadline) return;
        bananaMessage.textContent = result.message || "Enter the missing number.";
        if (result.hint) {
            hintText.textContent = result.hint;
            bananaSection.hidden = true;
        } else if (result.question) {
            const image = document.getElementById("bananaImage");
            image.src = result.question;
            bananaSection.hidden = false;
        } else if (action === "check") {
            bananaSection.hidden = true;
        }
    } catch (error) {
        if (version === questionVersion && !busy) {
            bananaMessage.textContent = error.message + " You can continue the IT quiz.";
        }
    } finally {
        if (version === questionVersion) {
            hintBusy = false;
            hintButton.disabled = busy || Boolean(hintText.textContent) || Date.now() >= deadline;
            bananaSubmit.disabled = busy || Date.now() >= deadline;
        }
    }
}

hintButton.addEventListener("click", () => requestHint("get"));
bananaForm.addEventListener("submit", event => {
    event.preventDefault();
    if (!bananaForm.reportValidity()) return;
    requestHint("check", { answer: Number(document.getElementById("bananaAnswer").value) });
});
document.getElementById("bananaImage").addEventListener("error", () => {
    bananaMessage.textContent = "Puzzle image unavailable. You can continue the IT quiz.";
});

startQuiz();
