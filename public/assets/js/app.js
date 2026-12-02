/**
 * Small interface behaviours. Every feature also works without JavaScript,
 * except copying to the clipboard and printing.
 *
 * Behaviours are attached through data- attributes in the views:
 *   data-confirm="..."        on a form: asks for confirmation before submitting
 *   data-copy="#selector"     on a button: copies the text of a field
 *   data-href="/logs/12"      on a table row: the whole row opens the link
 *   data-auto-submit          on a select: submits its form when changed
 *   data-dismiss              on a button: hides its parent flash message
 *   data-menu-toggle          opens the sidebar on small screens
 *   data-print                prints the page
 *   data-root-cause-toggle    on the incident status select: shows the cause field when resolving
 */
(function () {
    'use strict';

    // Confirmation before destructive actions.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Copy a text field to the clipboard.
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        const originalLabel = button.textContent;
        button.addEventListener('click', function () {
            const field = document.querySelector(button.dataset.copy);
            if (!field) {
                return;
            }
            const done = function () {
                button.textContent = button.dataset.copiedLabel || 'Copié';
                setTimeout(function () { button.textContent = originalLabel; }, 2000);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(field.value).then(done);
            } else {
                // Fallback for plain http on another machine.
                field.select();
                document.execCommand('copy');
                done();
            }
        });
    });

    // Clickable table rows. Real links inside the row keep their own behaviour.
    document.querySelectorAll('tr[data-href]').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, label, form')) {
                return;
            }
            if (window.getSelection().toString() !== '') {
                return; // the user is selecting text, not navigating
            }
            window.location.href = row.dataset.href;
        });
    });

    document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    document.querySelectorAll('[data-dismiss]').forEach(function (button) {
        button.addEventListener('click', function () { button.parentElement.remove(); });
    });

    // Mobile navigation.
    const menuButton = document.querySelector('[data-menu-toggle]');
    const sidebar = document.getElementById('sidebar');
    if (menuButton && sidebar) {
        const setOpen = function (open) {
            sidebar.classList.toggle('is-open', open);
            menuButton.setAttribute('aria-expanded', String(open));
        };
        menuButton.addEventListener('click', function (event) {
            event.stopPropagation();
            setOpen(!sidebar.classList.contains('is-open'));
        });
        document.addEventListener('click', function (event) {
            if (sidebar.classList.contains('is-open') && !sidebar.contains(event.target)) {
                setOpen(false);
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });
    }

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });

    // The root cause field is only relevant when resolving or closing an incident.
    const statusSelect = document.querySelector('[data-root-cause-toggle]');
    const rootCauseField = document.querySelector('[data-root-cause]');
    if (statusSelect && rootCauseField) {
        const update = function () {
            rootCauseField.hidden = !['resolved', 'closed'].includes(statusSelect.value);
        };
        statusSelect.addEventListener('change', update);
        update();
    }

    // Keep the clock in the top bar current.
    const clock = document.querySelector('[data-clock]');
    if (clock) {
        const format = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
        setInterval(function () { clock.textContent = format.format(new Date()); }, 30000);
    }
})();
