'use strict';

// Shared helper functions used by site.js and account.js
const byId = (id) => document.getElementById(id);
let csrf = '';

// The PHP API escapes display strings. Decode those entities, then use textContent.
function plain(value) {
    const entities = {'&amp;': '&', '&lt;': '<', '&gt;': '>', '&quot;': '"', '&#039;': "'"};
    return String(value ?? '—').replace(/&(?:amp|lt|gt|quot|#039);/g, (code) => entities[code]);
}

// Build an element with plain text instead of innerHTML to avoid XSS.
function element(tag, text = '') {
    const node = document.createElement(tag);
    node.textContent = plain(text);
    return node;
}

function message(text, error = false, target = byId('message')) {
    target.textContent = plain(text);
    target.classList.toggle('error', error);
    target.hidden = !text;
}

// GET reads data. POST sends a form and its session token to the PHP endpoint.
async function api(action, query = {}, form = null) {
    const params = new URLSearchParams(query);
    params.set('action', action);
    if (form) form.set('csrf_token', csrf);
    const response = await fetch(`api.php?${params}`, form ? {method: 'POST', body: form} : undefined);
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'FoodRescue could not complete the request.');
    return data;
}

// Basic regex checks before submitting forms (PHP checks everything again on the server).
function validate(form) {
    const value = (name) => form.elements[name]?.value.trim();
    if (form.elements.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value('email'))) return 'Enter a valid email address.';
    if (form.elements.contact_number && (!/^\+?[\d(). -]{7,25}$/.test(value('contact_number')) ||
        value('contact_number').replace(/\D/g, '').length < 7)) return 'Enter a contact number with at least seven digits.';
    if (form.elements.confirm_password && form.elements.password.value !== form.elements.confirm_password.value) return 'Passwords do not match.';
    for (const field of form.querySelectorAll('input[type="number"]')) {
        if (!/^[1-9]\d*$/.test(field.value)) return 'Enter quantities as positive whole numbers.';
    }
    const photo = form.elements.photo?.files[0];
    if (photo && (!/\.(jpe?g|png|webp)$/i.test(photo.name) || photo.size > 3 * 1024 * 1024)) return 'Choose a JPG, PNG, or WebP photo up to 3 MB.';
    return '';
}