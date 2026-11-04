
const registerForm = document.getElementById("registerForm");
const loginForm = document.getElementById("loginForm");
const logoutButton = document.getElementById("logoutButton");
const message = document.getElementById("message");

// Obtain a CSRF token from PHP.
async function getCsrfToken() {
    const response = await fetch("../backend/auth.php?action=csrf");

    if (!response.ok) {
        throw new Error("Could not get security token.");
    }

    const data = await response.json();
    return data.csrf_token;
}

// Send JSON to PHP.
async function sendRequest(action, details) {
    const token = await getCsrfToken();

    const response = await fetch(
        `../backend/auth.php?action=${action}`,
        {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": token
            },
            body: JSON.stringify(details)
        }
    );

    const data = await response.json();

    return {
        success: response.ok,
        message: data.message
    };
}

// Registration
if (registerForm) {
    registerForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        const name = document.getElementById("name").value.trim();
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;
        const confirm = document.getElementById("confirmPassword").value;

        if (password !== confirm) {
            message.textContent = "Passwords do not match.";
            return;
        }

        const button = registerForm.querySelector("button");
        button.disabled = true;

        try {
            const result = await sendRequest("register", {
                name, email, password
            });

            message.textContent = result.message;

            if (result.success) {
                registerForm.reset();
            }
        } catch (error) {
            message.textContent = "Registration unavailable.";
        } finally {
            button.disabled = false;
        }
    });
}

// Login
if (loginForm) {
    loginForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        const email = document.getElementById("loginEmail").value.trim();
        const password = document.getElementById("loginPassword").value;

        const button = loginForm.querySelector("button");
        button.disabled = true;

        try {
            const result = await sendRequest("login", {
                email, password
            });

            if (result.success) {
                window.location.href = "dashboard.php";
                return;
            }

            message.textContent = result.message;
        } catch (error) {
            message.textContent = "Login unavailable.";
        } finally {
            button.disabled = false;
        }
    });
}

// Logout
if (logoutButton) {
    logoutButton.addEventListener("click", async () => {
        logoutButton.disabled = true;

        try {
            const result = await sendRequest("logout", {});

            if (result.success) {
                window.location.href = "login.html";
                return;
            }

            message.textContent = result.message;
        } catch (error) {
            message.textContent = "Logout unavailable.";
        } finally {
            logoutButton.disabled = false;
        }
    });
}
