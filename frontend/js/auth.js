/*
 * Project: Book Quiz Champ
 * Developer: Sudharaka Lakshan
 * Module: CIS046-3 Software for Enterprise
 * Application design and implementation decisions: Developer.
 * AI assistance: Part of an AI-assisted project; see README.md for details.
 * AI-assisted code is subject to developer review and understanding.
 */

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
        status: response.status,
        message: data.message,
        verificationRequired: data.verification_required === true,
        localMailpit: data.local_mailpit === true
    };
}

// Inline verification is confirmed by PHP and bound to the current email.
if (registerForm) {
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirmPassword');
    const codeInput = document.getElementById('verificationCode');
    const sendButton = document.getElementById('sendCode');
    const verifyButton = document.getElementById('verifyCode');
    const registerButton = document.getElementById('registerButton');
    const status = document.getElementById('verificationStatus');
    let requested = false;
    let verifiedEmail = '';
    let expiresAt = 0;
    let cooldownUntil = 0;
    let busy = false;
    let registrationMessage = '';
    let emailVersion = 0;
    const currentEmail = () => emailInput.value.trim().toLowerCase();

    function showStatus(text, kind = '') {
        status.textContent = text;
        status.className = 'verification-status' + (kind ? ' ' + kind : '');
    }

    function updateControls() {
        if (verifiedEmail && Date.now() >= expiresAt) {
            verifiedEmail = '';
            requested = false;
            showStatus('Verification expired. Request a new code.', 'error');
        }
        const verified = verifiedEmail !== '' && verifiedEmail === currentEmail();
        const remaining = Math.max(0, Math.ceil((cooldownUntil - Date.now()) / 1000));
        const passwordsMatch = passwordInput.value === confirmInput.value;
        confirmInput.setCustomValidity(passwordsMatch ? '' : 'Passwords do not match.');
        let requirement = '';
        if (!nameInput.value.trim()) requirement = 'Enter your full name.';
        else if (!nameInput.validity.valid) requirement = 'Full name must be at most 100 characters.';
        else if (!emailInput.validity.valid) requirement = 'Enter a valid email address.';
        else if (!verified) requirement = 'Verify your email before registering.';
        else if (passwordInput.value.length < passwordInput.minLength) {
            requirement = 'Password must contain at least 12 characters.';
        } else if (!passwordInput.validity.valid || new TextEncoder().encode(passwordInput.value).length > 72) {
            requirement = 'Password must be at most 72 bytes.';
        } else if (!confirmInput.value) requirement = 'Confirm your password.';
        else if (!passwordsMatch) requirement = 'Passwords do not match.';
        else if (!confirmInput.validity.valid) requirement = 'Please check your password confirmation.';
        sendButton.disabled = busy || !emailInput.validity.valid || verified || remaining > 0;
        sendButton.textContent = remaining > 0 ? `Resend in ${remaining}s` : requested ? 'Resend Code' : 'Send Code';
        codeInput.disabled = busy || !requested || verified;
        verifyButton.disabled = busy || !requested || verified || !/^[0-9]{6}$/.test(codeInput.value);
        registerButton.disabled = busy || requirement !== '';
        message.textContent = registrationMessage || requirement;
    }

    emailInput.addEventListener('input', () => {
        emailVersion++;
        verifiedEmail = '';
        requested = false;
        codeInput.value = '';
        showStatus('');
        message.textContent = '';
        updateControls();
    });
    function fieldsChanged() {
        registrationMessage = '';
        updateControls();
    }
    registerForm.addEventListener('input', fieldsChanged);
    registerForm.addEventListener('change', fieldsChanged);
    setInterval(updateControls, 1000);

    sendButton.addEventListener('click', async () => {
        if (sendButton.disabled) return;
        const version = emailVersion;
        const email = currentEmail();
        busy = true;
        verifiedEmail = '';
        requested = false;
        codeInput.value = '';
        cooldownUntil = Date.now() + 60000;
        showStatus('Sending verification code...');
        updateControls();
        try {
            const result = await sendRequest('send_otp', { email });
            if (version !== emailVersion) return;
            requested = result.success;
            expiresAt = Date.now() + 300000;
            showStatus(result.message, result.success ? '' : 'error');
        } catch (error) {
            if (version === emailVersion) showStatus('Email could not be sent. Check Mailpit and try again.', 'error');
        } finally {
            busy = false;
            updateControls();
        }
    });

    verifyButton.addEventListener('click', async () => {
        if (verifyButton.disabled) return;
        const version = emailVersion;
        const email = currentEmail();
        busy = true;
        updateControls();
        try {
            const result = await sendRequest('verify_otp', { email, code: codeInput.value });
            if (version !== emailVersion) return;
            if (result.success) verifiedEmail = email;
            showStatus(result.success ? '\u2713 Email Verified' : result.message, result.success ? 'success' : 'error');
        } catch (error) {
            if (version === emailVersion) showStatus('Verification unavailable. Please try again.', 'error');
        } finally {
            busy = false;
            updateControls();
        }
    });

    registerForm.addEventListener('submit', async event => {
        event.preventDefault();
        updateControls();
        if (registerButton.disabled || !registerForm.reportValidity()) return;
        busy = true;
        registrationMessage = 'Registering...';
        updateControls();
        try {
            const result = await sendRequest('register', {
                name: nameInput.value.trim(), email: currentEmail(),
                password: passwordInput.value, confirmPassword: confirmInput.value
            });
            registrationMessage = result.message;
            if (result.status === 403) {
                verifiedEmail = '';
                requested = false;
                showStatus('Request a new code to verify your email again.', 'error');
            }
            if (result.success) {
                sessionStorage.setItem('registrationSuccess', 'Registration successful. Please log in.');
                window.location.href = 'login.html';
                return;
            }
        } catch (error) {
            registrationMessage = 'Registration unavailable. Please try again.';
        } finally {
            busy = false;
            updateControls();
        }
    });
    updateControls();
}

// Login
if (loginForm) {
    const emailInput = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');
    const button = document.getElementById('loginButton');
    const section = document.getElementById('loginVerification');
    const sendButton = document.getElementById('loginSendCode');
    const verifyButton = document.getElementById('loginVerifyCode');
    const codeInput = document.getElementById('loginCode');
    const status = document.getElementById('loginVerificationStatus');
    let busy = false;
    let requested = false;
    let verified = false;
    let cooldownUntil = 0;
    let credentialsVersion = 0;
    function showLoginStatus(text, kind = '') {
        status.textContent = text;
        status.className = 'verification-status' + (kind ? ' ' + kind : '');
    }
    function updateLoginControls() {
        const remaining = Math.max(0, Math.ceil((cooldownUntil - Date.now()) / 1000));
        button.disabled = busy;
        sendButton.disabled = busy || section.hidden || verified || remaining > 0;
        sendButton.textContent = remaining > 0 ? `Resend in ${remaining}s` : requested ? 'Resend Code' : 'Send Code';
        codeInput.disabled = busy || section.hidden || !requested || verified;
        verifyButton.disabled = codeInput.disabled || !/^[0-9]{6}$/.test(codeInput.value);
    }
    function resetLoginVerification() {
        credentialsVersion++;
        section.hidden = true;
        requested = false;
        verified = false;
        codeInput.value = '';
        showLoginStatus('');
        updateLoginControls();
    }
    emailInput.addEventListener('input', resetLoginVerification);
    passwordInput.addEventListener('input', resetLoginVerification);
    codeInput.addEventListener('input', updateLoginControls);
    setInterval(updateLoginControls, 1000);
    async function loginOtpRequest(action) {
        if (busy || section.hidden) return;
        const version = credentialsVersion;
        busy = true;
        if (action === 'login_send_otp') {
            requested = false;
            codeInput.value = '';
            cooldownUntil = Date.now() + 60000;
        }
        updateLoginControls();
        try {
            const result = await sendRequest(action, {
                email: emailInput.value.trim(), code: codeInput.value
            });
            if (version !== credentialsVersion) return;
            if (action === 'login_send_otp') requested = result.success;
            else verified = result.success;
            showLoginStatus(verified ? '\u2713 Email Verified. Click Login to continue.' : result.message,
                result.success ? (verified ? 'success' : '') : 'error');
        } catch (error) {
            if (version === credentialsVersion) showLoginStatus('Verification unavailable. Please try again.', 'error');
        } finally {
            busy = false;
            updateLoginControls();
        }
    }
    sendButton.addEventListener('click', () => {
        if (!sendButton.disabled) loginOtpRequest('login_send_otp');
    });
    verifyButton.addEventListener('click', () => {
        if (!verifyButton.disabled) loginOtpRequest('login_verify_otp');
    });
    const registrationSuccess = sessionStorage.getItem('registrationSuccess');
    if (registrationSuccess) {
        message.textContent = registrationSuccess;
        sessionStorage.removeItem('registrationSuccess');
    }
    loginForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (busy) return;
        resetLoginVerification();
        const version = credentialsVersion;

        const email = document.getElementById("loginEmail").value.trim();
        const password = document.getElementById("loginPassword").value;

        busy = true;
        updateLoginControls();

        try {
            const result = await sendRequest("login", {
                email, password
            });
            if (version !== credentialsVersion) return;

            if (result.success) {
                window.location.href = "dashboard.html";
                return;
            }

            message.textContent = result.message;
            if (result.verificationRequired) {
                section.hidden = false;
                document.getElementById('loginMailpit').hidden = !result.localMailpit;
            }
        } catch (error) {
            message.textContent = "Login unavailable.";
        } finally {
            busy = false;
            updateLoginControls();
        }
    });
    updateLoginControls();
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
