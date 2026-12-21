/* Sign-in, registration and password pages. Every form also works without this file. */
(() => {
    'use strict';

    document.documentElement.classList.add('js');
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];

    /* Password or email code ---------------------------------------------- */
    all('[data-methods]').forEach((root) => {
        const links = all('[data-to]', root);
        const panels = all('[data-panel]', root);
        links.forEach((link) => link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey) return;
            event.preventDefault();
            const method = link.dataset.to;
            if (root.dataset.method === method) return;

            // Carry the email address over, so it is typed only once.
            const typed = panels.find((panel) => !panel.hidden).querySelector('[name="email"]').value;
            root.dataset.method = method;
            links.forEach((item) => item.toggleAttribute('aria-current', false));
            link.setAttribute('aria-current', 'true');
            all('.auth-alert', root).forEach((notice) => notice.remove());
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.panel !== method;
                if (!panel.hidden && typed) panel.querySelector('[name="email"]').value = typed;
            });
            history.replaceState(null, '', link.href);
        }));
    });

    /* Show and hide the password ------------------------------------------ */
    all('[data-eye]').forEach((button) => {
        const input = button.parentElement.querySelector('input');
        button.hidden = false;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
        });
    });

    /* Six boxes drawn over one real input, so paste and autofill still work */
    all('[data-otp]').forEach((root) => {
        const input = root.querySelector('input');
        const boxes = all('.otp-boxes span', root);
        const draw = () => {
            const focused = document.activeElement === input;
            boxes.forEach((box, i) => {
                box.textContent = input.value[i] || '';
                box.classList.toggle('is-next', focused && i === Math.min(input.value.length, 5));
            });
        };
        const caretToEnd = () => input.setSelectionRange(input.value.length, input.value.length);
        // maxlength would cut a pasted "123 456" before the space is removed.
        input.removeAttribute('maxlength');
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 6);
            draw();
        });
        input.addEventListener('focus', () => { caretToEnd(); draw(); });
        input.addEventListener('click', caretToEnd);
        input.addEventListener('blur', draw);
        draw();
    });

    /* Messages under the fields -------------------------------------------- */
    const problem = (input) => {
        if (!input.value.trim()) {
            return {
                email: 'Enter your email address.', password: 'Enter your password.',
                name: 'Enter your business name.', code: 'Enter the code from the email.',
            }[input.name];
        }
        if (input.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim())) {
            return 'Enter a full email address, like name@example.com.';
        }
        if (input.name === 'code' && input.value.length !== 6) return 'Enter all 6 digits of the code.';
        if (input.autocomplete === 'new-password' && !(input.value.length >= 8 && /\p{L}/u.test(input.value) && /\d/.test(input.value))) {
            return 'Use at least 8 characters, with a letter and a number.';
        }
        return '';
    };
    const tell = (input, message) => {
        const note = input.closest('[data-field]').querySelector('.auth-note');
        input.toggleAttribute('aria-invalid', false);
        if (message) input.setAttribute('aria-invalid', 'true');
        note.textContent = message || note.dataset.hint;
    };

    /* Sending: check first, then block a second click ----------------------- */
    const restore = [];
    all('[data-auth]').forEach((form) => {
        const button = form.querySelector('[type="submit"]');
        const label = button.textContent;
        const inputs = all('[data-field] input', form);
        form.noValidate = true;
        inputs.forEach((input) => input.addEventListener('input', () => {
            if (input.hasAttribute('aria-invalid')) tell(input, '');
        }));
        form.addEventListener('submit', (event) => {
            const wrong = inputs.filter((input) => {
                const message = problem(input);
                tell(input, message);
                return message;
            });
            if (wrong.length) {
                event.preventDefault();
                wrong[0].focus();
                return;
            }
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = button.dataset.busy;
        });
        // The browser's Back button can bring the page back in its "sending" state.
        restore.push(() => {
            if (!button.hasAttribute('aria-busy')) return;
            button.removeAttribute('aria-busy');
            button.disabled = false;
            button.textContent = label;
        });
    });
    window.addEventListener('pageshow', (event) => { if (event.persisted) restore.forEach((run) => run()); });

    /* Wait before another code can be sent --------------------------------- */
    all('[data-resend]').forEach((button) => {
        const end = Date.now() + Number(button.dataset.resend) * 1000;
        const tick = () => {
            if (button.hasAttribute('aria-busy')) return;
            const left = Math.ceil((end - Date.now()) / 1000);
            button.disabled = left > 0;
            button.textContent = left > 0 ? `Resend code in ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}` : 'Resend code';
            if (left > 0) setTimeout(tick, 500);
        };
        tick();
    });
})();
