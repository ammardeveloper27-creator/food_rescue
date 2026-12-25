'use strict';

// Page state (current user, active screen, pagination)
const pages = { donations: 1, users: 1 };
const workspaceTitles = {
    workspace: 'Overview', 'add-donation': 'Add donation', donations: 'Donations',
    people: 'Users', reports: 'Reports', profile: 'Profile'
};
let user = null;
let sessionReady = false;
let screen = 'home';
let searchVersion = 0;

function button(label, onClick, style = 'secondary') {
    const node = element('button', label);
    node.type = 'button';
    node.className = `small ${style}`;
    node.addEventListener('click', onClick);
    return node;
}

// Switch between the homepage, public food browser, and donor/admin workspace.
function renderRoute(focusHeading = false) {
    let route = location.hash.slice(1) || 'home';
    let panel = [...document.querySelectorAll('[data-panel]')].find((item) => item.dataset.panel === route);
    if (panel && sessionReady && !user) return location.replace('login.html');
    if (panel?.dataset.role && user && !panel.dataset.role.split(' ').includes(user.role)) {
        route = 'workspace';
        panel = byId('workspace').querySelector('[data-panel="workspace"]');
        history.replaceState(null, '', '#workspace');
    }
    if (panel && !sessionReady) route = 'home';
    screen = route === 'food' ? 'food' : panel && sessionReady ? 'workspace' : 'home';
    document.body.classList.toggle('workspace-mode', screen === 'workspace');
    for (const view of document.querySelectorAll('[data-screen]')) view.hidden = view.dataset.screen !== screen;
    for (const item of document.querySelectorAll('[data-panel]')) item.hidden = screen !== 'workspace' || item !== panel;
    for (const link of document.querySelectorAll('[data-nav]')) {
        if (link.dataset.nav === route) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    }
    const heading = byId(screen === 'workspace' ? 'role-title' : route === 'how-it-works' ? 'steps-title' : screen === 'food' ? 'food-title' : 'hero-title');
    if (screen === 'workspace') {
        byId('role-title').textContent = route === 'workspace' ? `${user.role} dashboard` : workspaceTitles[route];
        byId('workspace-intro').textContent = route === 'workspace'
            ? (user.role === 'Donor' ? 'List surplus food with your pickup address and phone number.' : 'Review community listings, donor accounts, and reports.')
            : '';
    }
    document.title = screen === 'home' ? 'FoodRescue Simple' : `${heading.textContent} · FoodRescue`;
    if (focusHeading || route === 'how-it-works') {
        heading.focus({preventScroll: true});
        if (route === 'how-it-works') byId(route).scrollIntoView();
        else window.scrollTo(0, 0);
    }
    if (screen === 'food' && sessionReady) browse().catch(showError);
}

// Show or hide links and panels based on who is logged in.
function setUser(account) {
    if (user?.user_id !== account?.user_id) {
        for (const key of Object.keys(pages)) pages[key] = 1;
        for (const id of ['donation-rows', 'user-rows', 'stats', 'donation-statuses']) byId(id).replaceChildren();
        byId('recent-donations').replaceChildren(element('p', 'Loading donations…'));
        clearDonation();
    }
    user = account;
    byId('account-link').hidden = Boolean(user);
    byId('register-link').hidden = Boolean(user);
    byId('workspace-link').hidden = !user;
    byId('public-sign-out').hidden = !user;
    byId('donate-link').hidden = Boolean(user && user.role !== 'Donor');
    byId('donate-link').href = user?.role === 'Donor' ? '#add-donation' : 'register.html';
    for (const item of document.querySelectorAll('[data-role]:not([data-panel])')) {
        item.hidden = !user || !item.dataset.role.split(' ').includes(user.role);
    }
    byId('role-note').textContent = plain(user?.full_name ?? '');
    byId('recent-donations-note').textContent = user?.role === 'Donor'
        ? 'The latest listings you published.' : 'The latest listings from all donors.';
    const profile = byId('profile-form');
    for (const key of ['full_name', 'email', 'contact_number']) profile.elements[key].value = plain(user?.[key] ?? '');
}

// Fetch current session, CSRF token, timezone, and food categories on load.
async function loadSession() {
    const data = await api('session');
    csrf = data.csrf_token || '';
    sessionReady = true;
    setUser(data.user || null);
    byId('time-zone').textContent = `Local time: ${plain(data.timezone || 'UTC')}`;
    for (const select of document.querySelectorAll('[data-category]')) {
        const selected = select.value;
        select.options.length = 1;
        for (const category of data.categories) {
            const option = element('option', category.category_name);
            option.value = category.category_id;
            select.append(option);
        }
        select.value = selected;
    }
}

function pagination(id, data, load) {
    const nav = byId(id);
    nav.replaceChildren();
    if (!data || data.pages < 2) return;
    if (data.page > 1) nav.append(button('Previous', () => load(data.page - 1).catch(showError)));
    nav.append(element('span', `Page ${data.page} of ${data.pages}`));
    if (data.page < data.pages) nav.append(button('Next', () => load(data.page + 1).catch(showError)));
}

// Public food browser: anyone can view food, pickup address, and call the donor directly.
async function browse(page = 1) {
    const version = ++searchVersion;
    const count = byId('food-count');
    count.textContent = 'Loading listings…';
    const filters = new URLSearchParams(new FormData(byId('food-filter')));
    filters.set('page', page);
    let data;
    try {
        data = await api('browse', filters);
    } catch (error) {
        if (version !== searchVersion) return;
        count.textContent = 'Could not load listings.';
        throw error;
    }
    if (version !== searchVersion) return;
    const list = byId('food-list');
    list.replaceChildren();
    count.textContent = `${data.total} ${data.total === 1 ? 'matching donation' : 'matching donations'}`;
    if (!data.donations.length) {
        list.append(emptyState('No donations match your search', 'Try clearing the filters, or check back when more food is listed.'));
    }

    for (const row of data.donations) {
        const card = element('article');
        card.className = 'food-card';
        const media = element('div');
        media.className = 'food-card-media';
        const mark = element('img');
        mark.src = 'assets/mark.svg';
        mark.alt = '';
        mark.width = 44;
        mark.height = 44;
        media.append(mark);
        if (/^[a-f0-9]{32,64}\.(jpg|png|webp)$/.test(row.image_name ?? '')) {
            const photo = element('img');
            photo.src = `photo.php?name=${encodeURIComponent(row.image_name)}`;
            photo.alt = '';
            photo.loading = 'lazy';
            photo.className = 'food-photo';
            media.append(photo);
        }
        const category = element('span', row.category_name);
        category.className = 'category-tag';
        media.append(category);

        const content = element('div');
        content.className = 'food-card-content';
        const footer = element('div');
        footer.className = 'food-card-footer';
        const stock = element('span', `${row.quantity} ${Number(row.quantity) === 1 ? 'unit' : 'units'}`);
        stock.className = 'badge';
        const phone = plain(row.donor_phone);
        const call = element('a', `Call ${phone}`);
        call.className = 'button small';
        call.href = `tel:${phone.replace(/[^+\d]/g, '')}`;
        footer.append(stock, call);

        content.append(
            element('h3', row.food_name),
            element('p', row.description),
            element('p', `Address: ${row.pickup_location}`),
            element('p', `Donor: ${row.donor_name}`),
            element('p', `Pickup by: ${row.deadline_label}`),
            footer
        );
        card.append(media, content);
        list.append(card);
    }
    pagination('food-pages', data, browse);
}

// Fill the donation form when clicking "Edit" on an existing listing.
function openDonation(row) {
    const form = byId('donation-form');
    form.reset();
    message('', false, form.querySelector('.form-note'));
    for (const key of ['donation_id', 'food_name', 'description', 'category_id', 'quantity', 'pickup_location', 'deadline']) {
        form.elements[key].value = plain(row[key] ?? '');
    }
    byId('donation-heading').textContent = 'Edit donation';
    location.hash = 'add-donation';
}

function clearDonation() {
    const form = byId('donation-form');
    form.reset();
    form.elements.donation_id.value = '';
    byId('donation-heading').textContent = 'Add donation';
    message('', false, form.querySelector('.form-note'));
}

function emptyState(title, description) {
    const state = element('div');
    state.className = 'empty-state';
    const mark = element('img');
    mark.src = 'assets/mark.svg';
    mark.alt = '';
    mark.width = 41;
    mark.height = 41;
    state.append(mark, element('h3', title));
    if (description) state.append(element('p', description));
    return state;
}

function statusClass(label) {
    return label.toLowerCase().replace(/\W+/g, '-');
}

function statusBadge(label) {
    const badge = element('span', label);
    badge.className = `badge ${statusClass(label)}`;
    return badge;
}

// Overview panel: top stats, latest 3 donations, and status counts.
function renderOverview(data) {
    const {overview, stats} = data;
    const admin = user.role === 'Administrator';
    const labels = admin
        ? {users: 'Accounts', donations: 'Total donations', available: 'Available now', collected: 'Collected'}
        : {donations: 'My donations', available: 'Available now', collected: 'Collected', expired: 'Expired'};
    byId('stats').replaceChildren(...Object.entries(labels).map(([key, label]) => {
        const stat = element('div');
        stat.append(element('dt', label), element('dd', stats[key] ?? 0));
        return stat;
    }));

    const container = byId('recent-donations');
    const rows = overview.recent_donations;
    if (!rows.length) {
        container.replaceChildren(emptyState('No donations to show yet',
            admin ? 'New listings from donors will appear here.' : 'Publish a donation to start sharing food.'));
    } else {
        const list = element('ul');
        list.className = 'activity-list';
        for (const row of rows) {
            const item = element('li');
            item.className = 'activity-row';
            const thumb = element('span');
            thumb.className = 'activity-thumb';
            if (/^[a-f0-9]{32}\.(jpg|png|webp)$/.test(row.image_name ?? '')) {
                const img = element('img');
                img.src = `photo.php?name=${encodeURIComponent(row.image_name)}`;
                img.loading = 'lazy';
                img.alt = '';
                thumb.append(img);
            } else {
                thumb.setAttribute('aria-hidden', 'true');
                thumb.append(element('span', plain(row.food_name).slice(0, 1).toUpperCase()));
            }
            const text = element('div');
            text.className = 'activity-text';
            text.append(element('strong', row.food_name), element('p', `${row.quantity} units · By ${row.deadline_label}`));
            item.append(thumb, text, statusBadge(row.status));
            list.append(item);
        }
        container.replaceChildren(list);
    }

    byId('donation-statuses').replaceChildren(...['Available', 'Collected', 'Expired', 'Cancelled'].map((label) => {
        const item = element('div');
        item.className = `status-pill ${statusClass(label)}`;
        item.append(element('dt', label), element('dd', overview.donation_statuses[label] ?? 0));
        return item;
    }));
}

// Reusable table builder for Donations and Users panels.
function table(id, rows, columns, actions) {
    const container = byId(id);
    if (!rows.length) return container.replaceChildren(emptyState('No records to show yet'));
    const scroll = element('div');
    scroll.className = 'table-wrap';
    scroll.tabIndex = 0;
    const grid = element('table');
    const header = grid.createTHead().insertRow();
    const headers = columns.map(([label]) => label);
    if (actions) headers.push('Actions');
    for (const label of headers) {
        const heading = element('th', label);
        heading.scope = 'col';
        header.append(heading);
    }
    const body = grid.createTBody();
    for (const row of rows) {
        const line = body.insertRow();
        for (const [, key] of columns) {
            const cell = line.insertCell();
            if (key === 'status' || key === 'account_status') cell.append(statusBadge(row[key]));
            else cell.textContent = plain(row[key]);
        }
        if (actions) {
            const cell = line.insertCell();
            const links = element('div');
            links.className = 'actions';
            links.append(...actions(row));
            cell.append(links);
        }
    }
    scroll.append(grid);
    container.replaceChildren(scroll);
}

// Helper for action buttons (Mark collected, Cancel, Delete, Suspend/Restore).
function change(label, action, values, confirmText = '') {
    const control = button(label, async () => {
        if (confirmText && !window.confirm(confirmText)) return;
        const form = new FormData();
        for (const [key, value] of Object.entries(values)) form.set(key, value);
        control.disabled = true;
        control.textContent = 'Working…';
        try {
            const result = await api(action, {}, form);
            await refreshRecords();
            message(result.message || 'Saved.');
        } catch (error) { showError(error); }
        finally {
            control.disabled = false;
            control.textContent = label;
        }
    }, label === 'Delete' ? 'secondary danger' : label === 'Mark collected' ? '' : 'secondary');
    return control;
}

// Load donor or admin tables and overview data from api.php?action=dashboard.
async function dashboard() {
    if (!user) return;
    const account = user;
    const data = await api('dashboard', { donation_page: pages.donations, user_page: pages.users });
    if (user?.user_id !== account.user_id) return;
    const donor = user.role === 'Donor';
    const admin = user.role === 'Administrator';

    table('donation-rows', data.donations, [
        ['Food', 'food_name'], ...(admin ? [['Donor', 'donor_name'], ['Phone', 'donor_phone']] : []),
        ['Units', 'quantity'], ['Pickup address', 'pickup_location'], ['Deadline', 'deadline_label'], ['Status', 'status']
    ], donor ? (row) => {
        const id = {donation_id: row.donation_id};
        const options = [];
        if (row.can_collect) options.push(change('Mark collected', 'collect_donation', id, 'Mark this food as collected?'));
        if (row.can_edit) options.push(button('Edit', () => openDonation(row)));
        if (row.can_cancel) options.push(change('Cancel', 'cancel_donation', id, 'Cancel this donation?'));
        if (row.can_delete) options.push(change('Delete', 'delete_donation', id, 'Delete this donation?'));
        return options;
    } : null);

    table('user-rows', data.users, [
        ['Name', 'full_name'], ['Email', 'email'], ['Phone', 'contact_number'], ['Role', 'role'], ['Status', 'account_status']
    ], admin ? (row) => {
        if (row.role === 'Administrator') return [];
        const active = row.account_status === 'Active';
        return [change(active ? 'Suspend' : 'Restore', 'set_account',
            {user_id: row.user_id, account_status: active ? 'Suspended' : 'Active'}, 'Change this account status?')];
    } : null);

    renderOverview(data);
    for (const key of Object.keys(pages)) {
        pagination(`${key.slice(0, -1)}-pages`, data.pagination?.[key], async (page) => {
            pages[key] = page;
            await dashboard();
        });
    }
}

async function refreshRecords() {
    await Promise.all([dashboard(), screen === 'food' ? browse() : null]);
}

const showError = (error) => message(error.message || 'Something went wrong.', true);

// Form submissions (Add/Edit donation and Save profile)
for (const form of document.querySelectorAll('form[data-action]')) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const output = form.querySelector('.form-note') || byId('message');
        const invalid = validate(form);
        if (invalid) return message(invalid, true, output);
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        message('Working…', false, output);
        try {
            const action = form.dataset.action;
            const result = await api(action, {}, new FormData(form));
            if (action === 'save_profile') await loadSession();
            if (action === 'save_donation') {
                clearDonation();
                pages.donations = 1;
                location.hash = 'donations';
            }
            await refreshRecords();
            message(result.message || 'Saved.', false, action === 'save_profile' ? output : byId('message'));
        } catch (error) { message(error.message, true, output); }
        finally { submit.disabled = false; }
    });
}

// Filter, report, sign-out, and startup listeners
byId('food-filter').addEventListener('submit', (event) => {
    event.preventDefault();
    browse().catch(showError);
});
byId('food-filter').addEventListener('reset', () => requestAnimationFrame(() => browse().catch(showError)));
byId('report-filter').addEventListener('submit', async (event) => {
    event.preventDefault();
    const output = byId('report-result');
    try {
        const report = await api('report', new URLSearchParams(new FormData(event.currentTarget)));
        message(`${report.label}: ${report.donations} donations listed, ${report.collected} collected.`, false, output);
    } catch (error) { message(error.message, true, output); }
});
byId('reset-donation').addEventListener('click', clearDonation);

const signOutButtons = [byId('sign-out'), byId('public-sign-out')];
async function signOut() {
    for (const control of signOutButtons) control.disabled = true;
    try {
        const result = await api('logout', {}, new FormData());
        csrf = '';
        setUser(null);
        location.hash = 'home';
        message(result.message);
    } catch (error) { showError(error); }
    finally { for (const control of signOutButtons) control.disabled = false; }
}
for (const control of signOutButtons) control.addEventListener('click', signOut);

document.querySelector('.skip-link').addEventListener('click', (event) => {
    event.preventDefault();
    byId(screen === 'workspace' ? 'role-title' : screen === 'food' ? 'food-title' : 'hero-title').focus();
});
window.addEventListener('hashchange', () => renderRoute(true));
window.addEventListener('pageshow', (event) => {
    if (event.persisted) loadSession().then(() => {
        renderRoute();
        return dashboard();
    }).catch(showError);
});
renderRoute();
loadSession().then(() => {
    renderRoute();
    return dashboard();
}).catch(showError);
