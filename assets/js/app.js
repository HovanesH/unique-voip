/**
 * app.js — Unique VoIP Support Portal
 * Plain JavaScript (no libraries):
 *   1. Ticket search + filters (dashboards)
 *   2. Clickable table rows
 *   3. Form validation (new ticket, replies, login)
 *   4. Character counter
 *   5. Confirm dialogs + double-submit protection
 *   6. Demo account quick-fill (login page)
 *
 * NOTE: these checks are for a nicer user experience only.
 * PHP re-checks everything on the server.
 */
document.addEventListener('DOMContentLoaded', function () {

    /* ---------- 1. Search + filters ---------- */
    const table = document.querySelector('[data-filter-table]');
    if (table) {
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        const search = document.querySelector('[data-filter-search]');
        const selects = Array.from(document.querySelectorAll('select[data-filter]'));
        const noResults = document.querySelector('.no-results');

        function applyFilters() {
            const term = search ? search.value.trim().toLowerCase() : '';
            let visible = 0;

            rows.forEach(function (row) {
                const matchesText = row.textContent.toLowerCase().includes(term);
                // Each dropdown compares against the row's data-* attribute.
                const matchesSelects = selects.every(function (sel) {
                    return sel.value === '' || row.dataset[sel.dataset.filter] === sel.value;
                });
                const show = matchesText && matchesSelects;
                row.hidden = !show;
                if (show) visible++;
            });

            if (noResults) noResults.hidden = visible > 0;
        }

        if (search) search.addEventListener('input', applyFilters);

        /* Clickable stat cards: set the Status filter, then filter */
        const statusSelect = document.querySelector('select[data-filter="status"]');
        const statCards = Array.from(document.querySelectorAll('[data-stat-filter]'));
        function markActiveCard() {
            statCards.forEach(function (card) {
                card.classList.toggle('is-active', statusSelect.value !== '' && card.dataset.statFilter === statusSelect.value);
            });
        }
        statCards.forEach(function (card) {
            card.addEventListener('click', function () {
                // Clicking the active card again clears the filter.
                statusSelect.value = (statusSelect.value === card.dataset.statFilter) ? '' : card.dataset.statFilter;
                applyFilters();
                markActiveCard();
                table.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
        if (statusSelect) statusSelect.addEventListener('change', markActiveCard);
        selects.forEach(function (sel) { sel.addEventListener('change', applyFilters); });

        /* ---------- 2. Clickable rows ---------- */
        rows.forEach(function (row) {
            row.addEventListener('click', function (event) {
                if (event.target.closest('a')) return; // let real links work normally
                window.location.href = row.dataset.href;
            });
        });
    }

    /* ---------- 3. Form validation helpers ---------- */
    function showError(field, message) {
        const wrapper = field.closest('.field') || field.parentElement;
        const box = wrapper.querySelector('.field-error');
        wrapper.classList.toggle('has-error', Boolean(message));
        if (box) {
            box.textContent = message || '';
            box.hidden = !message;
        }
        return !message;
    }

    // Rules for the New Ticket form: field id -> function returning an error or ''
    const ticketRules = {
        subject: function (v) { return v.length < 5 ? 'Subject must be at least 5 characters.' : ''; },
        category: function (v) { return v === '' ? 'Please choose an issue category.' : ''; },
        extension_number: function (v) { return /^\d{2,6}$/.test(v) ? '' : 'Extension must be 2–6 digits (e.g. 101).'; },
        device_type: function (v) { return v === '' ? 'Please choose a device type.' : ''; },
        description: function (v) { return v.length < 20 ? 'Please add a little more detail (at least 20 characters).' : ''; }
    };

    const ticketForm = document.getElementById('ticket-form');
    if (ticketForm) {
        // Validate each field as the user leaves it...
        Object.keys(ticketRules).forEach(function (id) {
            const field = document.getElementById(id);
            field.addEventListener('blur', function () { showError(field, ticketRules[id](field.value.trim())); });
        });
        // ...and all fields on submit.
        ticketForm.addEventListener('submit', function (event) {
            let firstBad = null;
            Object.keys(ticketRules).forEach(function (id) {
                const field = document.getElementById(id);
                const ok = showError(field, ticketRules[id](field.value.trim()));
                if (!ok && !firstBad) firstBad = field;
            });
            if (firstBad) {
                event.preventDefault();
                firstBad.focus();
            }
        });
        // Extension: digits only.
        const ext = document.getElementById('extension_number');
        ext.addEventListener('input', function () { ext.value = ext.value.replace(/\D/g, ''); });
    }

    const replyForm = document.getElementById('reply-form');
    if (replyForm) {
        replyForm.addEventListener('submit', function (event) {
            const msg = document.getElementById('message');
            if (!showError(msg, msg.value.trim().length < 2 ? 'Please write a reply before sending.' : '')) {
                event.preventDefault();
                msg.focus();
            }
        });
    }

    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            const email = document.getElementById('email');
            const pass = document.getElementById('password');
            if (!email.value.includes('@') || pass.value === '') {
                event.preventDefault();
                alert('Please enter your email address and password.');
            }
        });
    }

    /* ---------- 4. Character counter ---------- */
    document.querySelectorAll('.char-count').forEach(function (counter) {
        const field = document.getElementById(counter.dataset.for);
        const update = function () { counter.textContent = field.value.length + ' / ' + field.maxLength; };
        field.addEventListener('input', update);
        update();
    });

    /* ---------- 5. Confirm + prevent double submit ---------- */
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }
            if (event.defaultPrevented) return;
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                // Disable shortly after submit so the click still goes through.
                setTimeout(function () { button.disabled = true; }, 0);
            }
        });
    });

    /* ---------- 6. Demo account quick-fill ---------- */
    document.querySelectorAll('.demo-fill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('email').value = btn.dataset.email;
            document.getElementById('password').value = btn.dataset.password;
            document.getElementById('password').focus();
        });
    });
});
