const dialog = document.getElementById('authDialog');
const dialogTitle = document.getElementById('dialogTitle');
const dialogMessage = document.getElementById('dialogMessage');
const dialogClose = document.getElementById('dialogClose');
let redirectAfterDialog = null;
let redirectTimer = null;

function showDialog(title, text, { redirect = null, autoRedirect = true } = {}) {
    window.clearTimeout(redirectTimer);
    redirectAfterDialog = redirect;
    dialogTitle.textContent = title;
    dialogMessage.textContent = text;
    dialog.hidden = false;
    dialogClose.focus();

    if (redirect && autoRedirect) {
        redirectTimer = window.setTimeout(() => window.location.assign(redirect), 1400);
    }
}

function closeDialog() {
    window.clearTimeout(redirectTimer);
    dialog.hidden = true;
    if (redirectAfterDialog) {
        window.location.assign(redirectAfterDialog);
        redirectAfterDialog = null;
    }
}

dialogClose.addEventListener('click', closeDialog);

async function postJson(url, payload) {
    let response;
    try {
        response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
            credentials: 'same-origin'
        });
    } catch {
        const error = new Error('We could not reach the sign-in service. Check your connection. If the problem continues, contact the support team.');
        error.isServiceIssue = true;
        throw error;
    }

    let result;
    try {
        result = await response.json();
    } catch {
        result = { message: 'The server could not complete this request. Please try again. If the problem continues, contact the support team.' };
    }

    if (!response.ok || !result.success) {
        const error = new Error(result.message || 'We could not complete your request. Please check your details and try again.');
        error.status = response.status;
        error.isServiceIssue = response.status >= 500;
        throw error;
    }
    return result;
}

function setInlineError(form, field, message) {
    const target = field || null;
    let output;
    if (target) {
        const wrapper = target.closest('.input-box');
        output = wrapper && wrapper.nextElementSibling;
        if (!output || !output.classList.contains('field-error')) {
            output = document.createElement('p');
            output.className = 'field-error';
            output.setAttribute('role', 'alert');
            if (wrapper) wrapper.insertAdjacentElement('afterend', output);
        }
        target.setAttribute('aria-invalid', 'true');
    } else {
        output = form.querySelector('.form-error');
        if (!output) {
            output = document.createElement('p');
            output.className = 'form-error';
            output.setAttribute('role', 'alert');
            const submit = form.querySelector('[type="submit"]');
            if (submit) submit.insertAdjacentElement('beforebegin', output);
            else form.append(output);
        }
    }
    output.textContent = message;
}

function clearInlineErrors(form) {
    form.querySelectorAll('.field-error, .form-error').forEach((node) => node.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach((node) => node.removeAttribute('aria-invalid'));
}

function validateForm(form) {
    clearInlineErrors(form);
    const invalidField = form.querySelector(':invalid');
    if (!invalidField) return true;
    invalidField.focus();
    setInlineError(form, invalidField, invalidField.validationMessage || 'Please complete this field.');
    return false;
}

function displayError(error, form, preferredField = null) {
    const message = error.message || 'We could not complete your request. Please try again.';
    const lower = message.toLowerCase();
    let field = preferredField;
    if (!field && form.id === 'loginForm' && /(email or password|email and password)/.test(lower)) {
        field = form.querySelector('#loginPassword');
    } else if (!field && /(email|address|account already exists|no firebase account)/.test(lower)) {
        field = form.querySelector('input[type="email"]');
    } else if (!field && /(password|credential|attempt|locked|sign in)/.test(lower)) {
        field = form.querySelector('input[type="password"]');
    }
    setInlineError(form, field, message);
}

function setBusy(button, busy, busyText) {
    button.disabled = busy;
    button.classList.toggle('is-loading', busy);
    const label = button.querySelector('[data-button-label]');
    if (label) {
        if (!button.dataset.originalLabel) button.dataset.originalLabel = label.textContent.trim();
        label.textContent = busy ? busyText : button.dataset.originalLabel;
    } else {
        if (!button.dataset.originalLabel) button.dataset.originalLabel = button.textContent.trim();
        button.textContent = busy ? busyText : button.dataset.originalLabel;
    }
}

document.querySelectorAll('.toggle-password').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.target);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.querySelector('.eye-open').hidden = show;
        button.querySelector('.eye-closed').hidden = !show;
        input.focus();
    });
});

const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!validateForm(registerForm)) return;

        const password = document.getElementById('registerPassword').value;
        const passwordMeetsRules = password.length >= 8
            && /[a-z]/.test(password)
            && /[A-Z]/.test(password)
            && /[0-9]/.test(password)
            && /[^A-Za-z0-9]/.test(password);
        if (!passwordMeetsRules) {
            const passwordField = document.getElementById('registerPassword');
            passwordField.focus();
            setInlineError(registerForm, passwordField, 'Use 8+ characters with uppercase, lowercase, a number, and a symbol.');
            return;
        }
        if (password !== document.getElementById('confirmPassword').value) {
            const confirmField = document.getElementById('confirmPassword');
            confirmField.focus();
            setInlineError(registerForm, confirmField, 'These passwords do not match. Please re-enter your password.');
            return;
        }

        const button = document.getElementById('registerButton');
        const redirectTarget = registerForm.dataset.redirect || 'index.php';
        const loginUrl = redirectTarget === 'index.php'
            ? 'login.php'
            : 'login.php?redirect=' + encodeURIComponent(redirectTarget);

        setBusy(button, true, 'Creating account');
        try {
            const result = await postJson('auth_register.php', {
                full_name: document.getElementById('registerName').value.trim(),
                email: document.getElementById('registerEmail').value.trim(),
                password
            });
            showDialog('Check your email', result.message, { redirect: loginUrl, autoRedirect: false });
        } catch (error) {
            displayError(error, registerForm);
        } finally {
            setBusy(button, false);
        }
    });
}

const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!validateForm(loginForm)) return;

        const button = document.getElementById('loginButton');
        const redirectTarget = loginForm.dataset.redirect || 'index.php';
        setBusy(button, true, 'Signing in');
        try {
            const result = await postJson('auth_login.php', {
                email: document.getElementById('loginEmail').value.trim(),
                password: document.getElementById('loginPassword').value,
                remember: document.getElementById('rememberMe').checked,
                redirect: redirectTarget
            });
            const destination = result.redirect || 'index.php';
            showDialog('Signed in', 'Welcome back. Taking you to the site now.', { redirect: destination });
        } catch (error) {
            displayError(error, loginForm);
        } finally {
            setBusy(button, false);
        }
    });

    const resetDialog = document.getElementById('resetDialog');
    const resetForm = document.getElementById('resetForm');
    const resetEmail = document.getElementById('resetEmail');

    function closeResetDialog() {
        resetDialog.hidden = true;
    }

    document.getElementById('forgotPasswordButton').addEventListener('click', () => {
        resetEmail.value = document.getElementById('loginEmail').value.trim();
        resetDialog.hidden = false;
        resetEmail.focus();
    });
    document.getElementById('cancelReset').addEventListener('click', closeResetDialog);
    resetDialog.addEventListener('click', (event) => {
        if (event.target === resetDialog) closeResetDialog();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !resetDialog.hidden) closeResetDialog();
    });

    resetForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearInlineErrors(resetForm);
        const invalidField = resetForm.querySelector(':invalid');
        if (invalidField) {
            invalidField.focus();
            setInlineError(resetForm, invalidField, invalidField.validationMessage || 'Enter the email address for your account.');
            return;
        }

        const button = document.getElementById('resetButton');
        setBusy(button, true, 'Sending link');
        try {
            const result = await postJson('auth_reset.php', { email: resetEmail.value.trim() });
            closeResetDialog();
            showDialog('Password reset requested', result.message);
        } catch (error) {
            displayError(error, resetForm, resetEmail);
        } finally {
            setBusy(button, false);
        }
    });
}
