'use strict';

// Handles both login.html and register.html using data-action on the form.
const form = byId('account-form');
const submit = form.querySelector('[type="submit"]');
const register = form.dataset.action === 'register';

if (!register && new URLSearchParams(location.search).get('created') === '1') {
    message('Donor account created. You can now sign in.');
}

// Show / hide password button.
const toggle = document.querySelector('.password-toggle');
toggle.addEventListener('click', () => {
    const visible = form.elements.password.type === 'password';
    form.elements.password.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(visible));
    toggle.textContent = visible ? 'Hide' : 'Show';
});

// Grab a CSRF token first; redirect away if already logged in.
api('session').then((data) => {
    if (data.user) return location.replace('./#workspace');
    csrf = data.csrf_token;
    submit.disabled = false;
}).catch(() => message('Could not load account services. Reload the page to try again.', true));

window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });

form.addEventListener('input', () => {
    const feedback = byId('message');
    if (!submit.disabled && feedback.classList.contains('error')) message('');
});

// Validate inputs, then send login or register request to api.php.
form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submit.disabled) return;
    const invalid = validate(form);
    if (invalid) return message(invalid, true);
    submit.disabled = true;
    message(register ? 'Creating account…' : 'Signing in…');
    try {
        await api(form.dataset.action, {}, new FormData(form));
        location.assign(register ? 'login.html?created=1' : './#workspace');
    } catch (error) {
        message(error.message, true);
        submit.disabled = false;
    }
});
