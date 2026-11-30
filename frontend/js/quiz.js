/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Project design, game logic and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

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
const answerFeedback = document.getElementById("answerFeedback");
const pauseButton = document.getElementById("pauseQuiz");
const pauseStatus = document.getElementById("pauseStatus");
let paused = false;
let pausedSeconds = 0;
let pauseBusy = false;
let bananaSubmissionToken = "";
let hintBusy = false;
let questionVersion = 0;

let currentQuestion = null;
let selectedAnswer = null;
let csrfToken = "";
let timer = null;
let deadline = 0;
let busy = false;
let bonusResultId = null;
let bonusToken = '';
let bonusBusy = false;
const bonusSection = document.getElementById('bonusSection');
const bonusForm = document.getElementById('bonusForm');
const bonusMessage = document.getElementById('bonusMessage');
const startBonusButton = document.getElementById('startBonus');
let selectedBananaDigit = null;

// Hint and bonus puzzles share the same single-digit selection.
document.querySelectorAll('.banana-digits').forEach(group => {
    for (let digit = 0; digit <= 9; digit++) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'banana-digit';
        button.textContent = digit;
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => {
            if (button.disabled) return;
            resetBananaSelection();
            selectedBananaDigit = digit;
            button.classList.add('selected');
            button.setAttribute('aria-pressed', 'true');
            group.closest('form').querySelector('[type="submit"]').disabled = false;
        });
        group.appendChild(button);
    }
});

function resetBananaSelection() {
    selectedBananaDigit = null;
    document.querySelectorAll('.banana-digit').forEach(button => {
        button.classList.remove('selected');
        button.setAttribute('aria-pressed', 'false');
    });
    bananaSubmit.disabled = true;
    document.getElementById('bonusSubmit').disabled = true;
}

function showFeedback(element, text = "", kind = "") {
    element.textContent = text;
    element.className = text ? "quiz-feedback" + (kind ? " " + kind : "") : "";
    element.hidden = !text;
}

function updatePlayControls() {
    const locked = busy || pauseBusy || paused;
    document.querySelectorAll(".answer-option").forEach(button => button.disabled = locked);
    submitButton.disabled = locked || selectedAnswer === null;
    hintButton.disabled = locked || hintBusy || currentQuestion?.hint_available === false || Boolean(hintText.textContent) || Date.now() >= deadline;
    bananaSubmit.disabled = hintButton.disabled || selectedBananaDigit === null;
    bananaForm.querySelectorAll('.banana-digit').forEach(button => button.disabled = hintButton.disabled);
    pauseButton.disabled = !currentQuestion || busy || hintBusy || pauseBusy;
    pauseButton.textContent = paused ? "Resume Quiz" : "Pause Quiz";
    pauseStatus.textContent = paused ? "Quiz Paused — Your progress is saved." : "";
    pauseStatus.hidden = !paused;
}

function applyQuestionClock(question) {
    clearInterval(timer);
    currentQuestion = question;
    showFeedback(hintText, question.hint ? 'Hint: ' + question.hint : '', 'success');
    if (question.hint) bananaSection.hidden = true;
    paused = question.paused === true;
    pausedSeconds = Math.max(0, question.seconds_left);
    deadline = Date.now() + pausedSeconds * 1000;
    if (!paused) timer = setInterval(updateTimer, 250);
    updatePlayControls();
    updateTimer();
}

function syncBananaState(result) {
    if (currentQuestion && typeof result.hint_available === "boolean") currentQuestion.hint_available = result.hint_available;
    if (typeof result.submission_token === "string") bananaSubmissionToken = result.submission_token;
    if (result.paused === true) {
        paused = true;
        pausedSeconds = Math.max(0, result.seconds_left);
        clearInterval(timer);
        updatePlayControls();
    }
    if (typeof result.seconds_left === "number") {
        // Never extend a running deadline due to network delay or rounding.
        deadline = Math.min(deadline, Date.now() + Math.max(0, result.seconds_left) * 1000);
        updateTimer();
    }
}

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
        error.result = result;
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
    showFeedback(hintText, question.hint ? 'Hint: ' + question.hint : '', 'success');
    hintButton.disabled = Boolean(question.hint);
    bananaSection.hidden = true;
    bananaSubmissionToken = "";
    showFeedback(bananaMessage);
    showFeedback(answerFeedback);
    bananaForm.reset();
    resetBananaSelection();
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
            if (busy || paused || pauseBusy) return;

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

    // PHP decides whether this is a running deadline or frozen remaining time.
    applyQuestionClock(question);
}

// Update the visible countdown.
function updateTimer() {
    const seconds = Math.max(
        0,
        Math.ceil(paused ? pausedSeconds : (deadline - Date.now()) / 1000)
    );

    timerText.textContent =
        String(Math.floor(seconds / 60)).padStart(2, "0") + ":" + String(seconds % 60).padStart(2, "0");

    if (seconds === 0 && !paused) {
        clearInterval(timer);

        if (!busy && !pauseBusy) {
            submitAnswer(null);
        }
    }
}

// Submit the selected answer to PHP.
async function submitAnswer(answer) {
    if (busy || paused || pauseBusy || !currentQuestion) return;

    busy = true;
    clearInterval(timer);
    submitButton.disabled = true;
    hintButton.disabled = true;
    bananaSection.hidden = true;
    updatePlayControls();

    document.querySelectorAll(".answer-option")
        .forEach(button => button.disabled = true);

    showFeedback(answerFeedback, "Checking answer...");

    try {
        const result = await api(answer === null && Date.now() >= deadline ? "expire" : "answer", {
            question_id: currentQuestion.id,
            answer: answer
        });

        const receivedAt = Date.now();
        const feedback = result.expired
            ? "Time is up."
            : result.correct
                ? "\u2713 Correct Answer"
                : "\u2715 Incorrect Answer";
        showFeedback(answerFeedback, feedback, result.correct ? "success" : "error");
        // This question is already submitted. Penalties apply only to Banana retries.
        await new Promise(resolve => setTimeout(resolve, 1000));
        if (result.completed) {
            showResult(result);
            return;
        }
        result.question.seconds_left = Math.max(0,
            result.question.seconds_left - (Date.now() - receivedAt) / 1000);
        showQuestion(result.question);

    } catch (error) {
        if (error.status === 404 || error.status === 409) {
            try {
                const saved = await api('question');
                if (saved.completed) showResult(saved);
                else showQuestion(saved.question);
                return;
            } catch (recoveryError) {
                try { showResult(await api('result&difficulty=' + encodeURIComponent(difficulty))); return; }
                catch (resultError) { /* Keep the original error visible. */ }
            }
        }
        if (error.result?.question?.paused) {
            showQuestion(error.result.question);
            return;
        }
        showFeedback(answerFeedback, error.message, "error");

        // Let the player retry if the request failed.
        busy = false;
        updatePlayControls();
        submitButton.disabled = false;
        submitButton.textContent = "Retry Submission";
        hintButton.disabled = hintBusy || currentQuestion?.hint_available === false || Boolean(hintText.textContent) || Date.now() >= deadline;

        if (Date.now() >= deadline) {
            selectedAnswer = null;
        } else if (!paused && currentQuestion) {
            clearInterval(timer);
            timer = setInterval(updateTimer, 250);
            updateTimer();
        }
    }
}

// Display final results from the server.
function showResult(result) {
    clearInterval(timer);
    currentQuestion = null;
    paused = false;
    updatePlayControls();
    questionVersion++;

    quizSection.hidden = true;
    resultSection.hidden = false;

    document.getElementById("finalScore").textContent =
        `${result.score} / ${result.total}`;

    document.getElementById("resultMessage").textContent = result.status === 'bonus_passed'
        ? `Bonus Passed! Your score remains ${result.score}/4.` : result.bonus_available
        ? `Score: ${result.score}/4. A Banana Bonus Challenge is available.` : result.passed
            ? "Congratulations! You passed the quiz."
            : "Not Passed. You can practise and try again.";

    if (bonusResultId !== result.result_id) {
        resetBananaSelection();
        bonusToken = '';
        bonusForm.hidden = true;
        showFeedback(bonusMessage);
    }
    bonusResultId = result.result_id;
    bonusSection.hidden = !result.bonus_available;
    document.getElementById('bonusAttempts').textContent = `${result.bonus_attempts} of 3 attempts used`;
    // Preserve the saved result across refresh without starting a new quiz.
    params.set('result', String(result.result_id));
    params.set('game', String(result.game_id));
    params.delete('bonus');
    params.delete('resume');
    window.history.replaceState(null, '', window.location.pathname + '?' + params.toString());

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

        const savedResultId = params.get('bonus') || params.get('result');
        if (savedResultId) {
            showResult(await api('result&result_id=' + encodeURIComponent(savedResultId)
                + '&difficulty=' + encodeURIComponent(difficulty)
                + (params.has('game') ? '&game_id=' + encodeURIComponent(params.get('game')) : '')));
            return;
        }

        if (params.get("resume") === "1") {
            // Consume the dashboard intent so a later refresh cannot unpause a quiz.
            params.delete("resume");
            window.history.replaceState(null, "", window.location.pathname + "?" + params.toString() + window.location.hash);
            const saved = await api("question");
            if (saved.completed) {
                showResult(saved);
                return;
            }
            showQuestion(saved.question);
            if (saved.question.paused) await setQuizPaused(false);
            return;
        }

        // Refreshing a finished quiz should show its result, not start again.
        if (performance.getEntriesByType("navigation")[0]?.type === "reload") {
            try {
                const saved = await api('question');
                if (saved.completed) showResult(saved);
                else showQuestion(saved.question);
                return;
            } catch (error) {
                if (error.status !== 404 && !(error.status === 409 && error.message === 'Quiz completed. View your result.')) throw error;
            }
            try {
                const result = await api("result&difficulty=" + encodeURIComponent(difficulty));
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
            if (result.completed) showResult(result);
            else showQuestion(result.question);
        }

    } catch (error) {
        quizSection.hidden = true;
        message.textContent = error.message;
    }
}

// Hint requests keep the timer running; PHP enforces wrong-answer penalties.
async function requestHint(action, details = {}) {
    if (busy || paused || pauseBusy || hintBusy || !currentQuestion || Date.now() >= deadline) return;
    const version = questionVersion;
    const questionId = currentQuestion.id;
    hintBusy = true;
    hintButton.disabled = true;
    bananaSubmit.disabled = true;
    updatePlayControls();
    showFeedback(bananaMessage, action === "check"
        ? "Checking Banana answer..." : "Loading Banana puzzle...");
    try {
        const result = await api(action, {
            question_id: questionId, ...details,
            submission_token: bananaSubmissionToken
        }, "banana");
        // Ignore a response belonging to a question that has already ended.
        if (version !== questionVersion || busy) return;
        if (result.completed) { showResult(result); return; }
        const incorrect = action === "check" && result.correct === false;
        showFeedback(bananaMessage, incorrect
            ? "\u2715 Incorrect Answer\nIncorrect Banana answer — 10 seconds deducted from your timer."
            : result.message || "Enter the missing number.",
            incorrect ? "error" : result.hint ? "success" : "");
        if (result.hint) {
            showFeedback(hintText, 'Hint: ' + result.hint, 'success');
            bananaSection.hidden = true;
            if (result.correct === true && Number.isInteger(result.answer_index)) {
                const option = optionsBox.children[result.answer_index];
                if (option) {
                    option.classList.add('hint-reveal');
                    setTimeout(() => option.classList.remove('hint-reveal'), 1000);
                }
            }
        } else if (result.question) {
            resetBananaSelection();
            const image = document.getElementById("bananaImage");
            image.src = result.question;
            bananaSection.hidden = false;
        }
        syncBananaState(result);
    } catch (error) {
        if (version === questionVersion && !busy) {
            showFeedback(bananaMessage, error.message, "error");
            if (error.result) syncBananaState(error.result);
        }
    } finally {
        if (version === questionVersion) {
            hintBusy = false;
            hintButton.disabled = busy || Boolean(hintText.textContent) || Date.now() >= deadline;
            updatePlayControls();
        }
    }
}

async function setQuizPaused(shouldPause) {
    if (busy || hintBusy || pauseBusy || !currentQuestion) return false;
    if (shouldPause && paused) return true;
    pauseBusy = true;
    updatePlayControls();
    try {
        const result = await api(shouldPause ? "pause" : "resume", { question_id: currentQuestion.id });
        if (result.completed) { showResult(result); return true; }
        applyQuestionClock(result.question);
        return result.question.paused === shouldPause;
    } catch (error) {
        // Recover the authoritative state if a response was lost or time expired.
        try {
            const result = error.result?.question ? error.result : await api("question");
            if (result.completed) { showResult(result); return false; }
            if (result.question.id === currentQuestion.id) applyQuestionClock(result.question);
            else showQuestion(result.question);
        } catch (recoveryError) {
            // Keep navigation on this page when the saved state cannot be confirmed.
        }
        showFeedback(answerFeedback, error.message, "error");
        return false;
    } finally {
        pauseBusy = false;
        updatePlayControls();
        if (currentQuestion) updateTimer();
    }
}

pauseButton.addEventListener("click", () => {
    if (!pauseButton.disabled) setQuizPaused(!paused);
});

document.querySelectorAll(".dashboard-link").forEach(link => {
    link.addEventListener("click", async event => {
        event.preventDefault();
        if (!currentQuestion) {
            if (!resultSection.hidden) window.location.href = "dashboard.html";
            else showFeedback(answerFeedback, "Please wait for the quiz to load before returning to the dashboard.", "error");
            return;
        }
        if (busy || hintBusy || pauseBusy) return;
        if (await setQuizPaused(true)) window.location.href = "dashboard.html";
    });
});

hintButton.addEventListener("click", () => requestHint("get"));
bananaForm.addEventListener("submit", event => {
    event.preventDefault();
    if (bananaSubmit.disabled || selectedBananaDigit === null) return;
    requestHint("check", { answer: selectedBananaDigit });
});
document.getElementById("bananaImage").addEventListener("error", () => {
    showFeedback(bananaMessage, "Puzzle image unavailable. You can continue the IT quiz.", "error");
});

async function requestBonus(action) {
    if (bonusBusy || !bonusResultId) return;
    if (action === 'bonus_check' && selectedBananaDigit === null) return;
    bonusBusy = true;
    startBonusButton.disabled = true;
    document.getElementById('bonusSubmit').disabled = true;
    bonusForm.querySelectorAll('.banana-digit').forEach(button => button.disabled = true);
    showFeedback(bonusMessage, action === 'bonus_get' ? 'Loading bonus puzzle...' : 'Checking bonus answer...');
    try {
        const result = await api(action, {
            result_id: bonusResultId, submission_token: bonusToken,
            answer: selectedBananaDigit
        }, 'banana');
        showResult(result);
        if (result.submission_token) bonusToken = result.submission_token;
        if (result.question) {
            resetBananaSelection();
            document.getElementById('bonusImage').src = result.question;
            bonusForm.hidden = false;
            startBonusButton.textContent = 'Reopen Bonus Challenge';
        }
        if (result.message) showFeedback(bonusMessage, result.message, result.correct ? 'success' : 'error');
    } catch (error) {
        showFeedback(bonusMessage, error.message, 'error');
        if (error.status === 409) bonusForm.hidden = true;
    } finally {
        bonusBusy = false;
        startBonusButton.disabled = false;
        document.getElementById('bonusSubmit').disabled = selectedBananaDigit === null;
        bonusForm.querySelectorAll('.banana-digit').forEach(button => button.disabled = false);
    }
}
startBonusButton.addEventListener('click', () => requestBonus('bonus_get'));
bonusForm.addEventListener('submit', event => {
    event.preventDefault();
    if (!document.getElementById('bonusSubmit').disabled) requestBonus('bonus_check');
});
document.getElementById('bonusImage').addEventListener('error', () => {
    bonusForm.hidden = true;
    showFeedback(bonusMessage, 'Puzzle image unavailable. Reopen the challenge; no attempt was used.', 'error');
});

startQuiz();
