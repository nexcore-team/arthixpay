/* Merchant dashboard. Saving, searching and paging are done by the server. This file adds dialogs, copying and the chart labels. */
(() => {
    'use strict';

    const all = (selector, root = document) => [...root.querySelectorAll(selector)];

    const toast = (text) => {
        document.querySelector('.app-toast')?.remove();
        const box = document.createElement('p');
        box.className = 'app-toast';
        box.setAttribute('role', 'status');
        box.textContent = text;
        document.body.append(box);
        setTimeout(() => box.remove(), 4000);
    };

    const copy = async (text) => {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const area = document.createElement('textarea');
            area.value = text;
            (document.querySelector('dialog[open]') || document.body).append(area);
            area.select();
            document.execCommand('copy');
            area.remove();
        }
    };

    /* Dashboard theme: light is the default; dark is a complete token-based alternative. */
    const themeToggle = document.querySelector('[data-theme-toggle]');
    const setDashboardTheme = (theme) => {
        const dark = theme === 'dark';
        document.documentElement.dataset.dashboardTheme = dark ? 'dark' : 'light';
        if (themeToggle) {
            themeToggle.setAttribute('aria-pressed', String(dark));
            themeToggle.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
            themeToggle.title = dark ? 'Switch to light theme' : 'Switch to dark theme';
        }
        try { localStorage.setItem('arthixpay-dashboard-theme', dark ? 'dark' : 'light'); } catch (_) {}
    };
    setDashboardTheme(document.documentElement.dataset.dashboardTheme === 'dark' ? 'dark' : 'light');
    themeToggle?.addEventListener('click', () => {
        const isDark = document.documentElement.dataset.dashboardTheme === 'dark';
        setDashboardTheme(isDark ? 'light' : 'dark');
    });

    /* Ctrl/Cmd + K focuses the global transaction search. */
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            const search = document.getElementById('app-global-search');
            if (!search) return;
            event.preventDefault();
            search.focus();
            search.select();
        }
    });

    /* Menu on small screens ------------------------------------------------ */
    const menuApps = new Set();
    all('[data-menu]').forEach((button) => {
        const app = button.closest('.app');
        if (!app || menuApps.has(app)) return;
        menuApps.add(app);
        const menuButtons = all('[data-menu]', app);
        const set = (open) => {
            app.classList.toggle('is-open', open);
            menuButtons.forEach((item) => {
                item.setAttribute('aria-expanded', String(open));
                item.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
                item.title = open ? 'Close navigation' : 'Open navigation';
            });
        };
        menuButtons.forEach((item) => item.addEventListener('click', () => set(!app.classList.contains('is-open'))));
        app.querySelector('.app-side').addEventListener('click', (event) => { if (event.target.closest('a')) set(false); });
        all('[data-menu-close]', app).forEach((closeButton) => closeButton.addEventListener('click', () => set(false)));
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && app.classList.contains('is-open')) { set(false); menuButtons[0]?.focus(); } });
    });

    /* Sidebar accordion: exclusive open state with accessible animated panels. */
    const accordionButtons = all('[data-side-accordion]');
    accordionButtons.forEach((button) => {
        const panel = document.getElementById(button.dataset.panel);
        const group = button.closest('.side-accordion');
        if (!panel || !group) return;

        const initiallyOpen = button.getAttribute('aria-expanded') === 'true';
        panel.inert = !initiallyOpen;
        panel.setAttribute('aria-hidden', String(!initiallyOpen));

        button.addEventListener('click', () => {
            const shouldOpen = button.getAttribute('aria-expanded') !== 'true';

            accordionButtons.forEach((other) => {
                const otherPanel = document.getElementById(other.dataset.panel);
                const otherGroup = other.closest('.side-accordion');
                other.setAttribute('aria-expanded', 'false');
                otherGroup?.classList.remove('is-open');
                if (otherPanel) {
                    otherPanel.inert = true;
                    otherPanel.setAttribute('aria-hidden', 'true');
                }
            });

            if (shouldOpen) {
                button.setAttribute('aria-expanded', 'true');
                group.classList.add('is-open');
                panel.inert = false;
                panel.setAttribute('aria-hidden', 'false');
            }
        });
    });

    /* Dialogs --------------------------------------------------------------- */
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open]');
        if (opener) document.getElementById(opener.dataset.open).showModal();
        if (event.target.closest('[data-close]') || event.target.matches('dialog.app-dialog')) event.target.closest('dialog').close();
    });
    // The server found a mistake: show the form again.
    all('dialog.app-dialog').find((dialog) => dialog.querySelector('[aria-invalid]'))?.showModal();

    /* Ask before anything that cannot be undone ------------------------------ */
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.dataset.confirm || form.dataset.sure) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const dialog = document.createElement('dialog');
        dialog.className = 'app-dialog';
        const text = document.createElement('p');
        const actions = document.createElement('div');
        const no = document.createElement('button');
        const yes = document.createElement('button');
        text.id = 'confirm-text';
        text.textContent = form.dataset.confirm;
        dialog.setAttribute('aria-labelledby', text.id);
        actions.className = 'app-actions';
        no.className = 'app-button';
        no.textContent = 'Keep it';
        yes.className = `app-button ${form.querySelector('.app-icon-button') ? 'is-danger' : 'is-main'}`;
        yes.textContent = form.dataset.confirmButton;
        no.type = yes.type = 'button';
        no.addEventListener('click', () => dialog.close());
        yes.addEventListener('click', () => {
            dialog.close();
            form.dataset.sure = '1';
            form.requestSubmit();
            delete form.dataset.sure;
        });
        dialog.addEventListener('close', () => dialog.remove());
        actions.append(no, yes);
        dialog.append(text, actions);
        form.closest('.app').append(dialog);
        dialog.showModal();
    }, true);

    /* Copy --------------------------------------------------------------------- */
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-text], [data-copy-from]');
        if (!button) return;
        await copy(button.dataset.copyText ?? button.closest('dialog').querySelector(`[data-fill="${button.dataset.copyFrom}"]`).textContent);
        const label = button.querySelector('span');
        const before = button.dataset.label ??= label.textContent;
        label.textContent = 'Copied';
        setTimeout(() => { label.textContent = before; }, 1600);
    });

    /* Payment details ------------------------------------------------------------ */
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-receipt]');
        if (!button) return;
        const row = button.closest('tr');
        const dialog = button.closest('.app').querySelector('[data-receipt-dialog]');
        const fill = (name, value) => { dialog.querySelector(`[data-fill="${name}"]`).textContent = value; };
        const cell = (name) => row.querySelector(`[data-cell="${name}"]`);
        dialog.querySelector('[data-fill="state"]').replaceChildren(cell('state').firstElementChild.cloneNode(true));
        fill('amount', cell('amount').textContent);
        fill('customer', button.textContent);
        fill('reference', button.dataset.reference);
        fill('order', cell('order').textContent);
        fill('channel', cell('channel').textContent);
        fill('time', button.dataset.time);
        dialog.showModal();
    });

    /* Chart: name the day and amount under the pointer ------------------------------ */
    all('[data-chart]').forEach((chart) => {
        const tip = chart.querySelector('[data-chart-tip]');
        const show = (event) => {
            const bar = event.target.closest('[data-tip]');
            if (!bar) return;
            tip.textContent = bar.dataset.tip;
            tip.hidden = false;
            const box = chart.getBoundingClientRect();
            const middle = bar.getBoundingClientRect();
            const half = tip.offsetWidth / 2;
            tip.style.left = `${Math.min(box.width - half, Math.max(half, middle.left + middle.width / 2 - box.left))}px`;
        };
        chart.addEventListener('pointerover', show);
        chart.addEventListener('focusin', show);
        chart.addEventListener('pointerleave', () => { tip.hidden = true; });
        chart.addEventListener('focusout', () => { tip.hidden = true; });
    });

    /* Forms ----------------------------------------------------------------------- */
    // A date is sent only when it is complete and possible, not while the year is being typed.
    all('[data-auto]').forEach((field) => field.addEventListener('change', () => { if (field.checkValidity()) field.form.requestSubmit(); }));
    all('.app-dates').forEach((group) => {
        const [from, to] = all('input', group);
        const limit = () => { to.min = from.value || '2020-01-01'; };
        from.addEventListener('input', limit);
        limit();
    });
    all('[data-file] input').forEach((input) => input.addEventListener('change', () => {
        const note = input.parentElement.querySelector('[data-file-name]');
        const file = input.files[0];
        const tooBig = file && file.size > 5 * 1024 * 1024;
        input.toggleAttribute('aria-invalid', Boolean(tooBig));
        input.setCustomValidity(tooBig ? 'This file is larger than 5 MB.' : '');
        note.textContent = !file ? 'No file chosen' : tooBig ? 'This file is larger than 5 MB.' : file.name;
    }));

    all('[data-setup]').forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        const setup = document.getElementById('verification-setup');
        setup.open = true;
        setup.scrollIntoView({ block: 'start' });
        setup.querySelector('[data-step]:not([hidden]) input')?.focus({ preventScroll: true });
    }));

    /* Business verification in steps ------------------------------------------------ */
    all('[data-wizard]').forEach((form) => {
        const steps = all('[data-step]', form);
        const marks = all('[data-wizard-steps] li', form);
        const back = form.querySelector('[data-wizard-back]');
        const next = form.querySelector('[data-wizard-next]');
        const send = form.querySelector('[type="submit"]');
        let now = 0;

        const summary = () => {
            const rows = all('.app-field :is(input, select)', form).map((field) => [form.querySelector(`label[for="${field.id}"]`).textContent, field.value]);
            all('[data-file]', form).forEach((file) => {
                const chosen = file.querySelector('input').files[0];
                rows.push([file.querySelector('b').textContent, chosen ? chosen.name : 'Saved file']);
            });
            form.querySelector('[data-wizard-summary]').replaceChildren(...rows.map(([name, value]) => {
                const row = document.createElement('div');
                row.append(Object.assign(document.createElement('dt'), { textContent: name }), Object.assign(document.createElement('dd'), { textContent: value }));
                return row;
            }));
        };
        const show = (step, focus = true) => {
            now = step;
            const last = now === steps.length - 1;
            if (last) summary();
            steps.forEach((item, i) => { item.hidden = i !== now; });
            marks.forEach((mark, i) => {
                mark.classList.toggle('is-done', i < now);
                mark.toggleAttribute('aria-current', false);
                if (i === now) mark.setAttribute('aria-current', 'step');
            });
            back.hidden = now === 0;
            next.hidden = last;
            send.hidden = !last;
            if (focus) (steps[now].querySelector('input:not([type="file"]), [data-file] input') || send).focus({ preventScroll: true });
        };
        const ready = () => {
            const wrong = all('input, select', steps[now]).find((field) => !field.checkValidity());
            wrong?.reportValidity();
            return !wrong;
        };

        form.querySelector('[data-wizard-steps]').hidden = false;
        next.addEventListener('click', () => { if (ready()) show(now + 1); });
        back.addEventListener('click', () => show(now - 1));
        // Enter moves to the next step. Only the last step sends the form.
        form.addEventListener('submit', (event) => {
            if (now === steps.length - 1) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            if (ready()) show(now + 1);
        });
        form.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || now === steps.length - 1 || !event.target.matches('input')) return;
            event.preventDefault();
            next.click();
        });
        // After a mistake found by the server, open the step that has it.
        show(Math.max(0, steps.findIndex((step) => step.querySelector('[aria-invalid]'))), false);
    });

    /* Profile photo: choose, move and zoom inside the circle, then send a square of 512 pixels -------- */
    all('[data-photo]').forEach((input) => {
        const SIZE = 512;
        const form = input.form;
        const note = document.querySelector('[data-photo-note]');
        const dialog = document.querySelector('[data-crop]');
        const stage = dialog.querySelector('[data-crop-stage]');
        const picture = dialog.querySelector('[data-crop-image]');
        const zoom = dialog.querySelector('[data-crop-zoom]');
        const fingers = new Map();
        let x = 0, y = 0; // the point of the photo that is in the middle of the circle

        const scale = () => (stage.clientWidth / Math.min(picture.naturalWidth, picture.naturalHeight)) * Number(zoom.value);
        const draw = () => {
            const s = scale();
            const half = stage.clientWidth / 2 / s;
            // The photo always fills the circle.
            x = Math.min(picture.naturalWidth - half, Math.max(half, x));
            y = Math.min(picture.naturalHeight - half, Math.max(half, y));
            picture.style.width = `${picture.naturalWidth * s}px`;
            picture.style.transform = `translate(${stage.clientWidth / 2 - x * s}px, ${stage.clientHeight / 2 - y * s}px)`;
            dialog.querySelector('[data-crop-percent]').textContent = `${Math.round(zoom.value * 100)}%`;
        };
        const center = () => {
            zoom.value = 1;
            x = picture.naturalWidth / 2;
            y = picture.naturalHeight / 2;
            draw();
        };
        const tell = (text, bad) => {
            note.textContent = text;
            note.toggleAttribute('role', false);
            if (bad) note.setAttribute('role', 'alert');
        };
        const refuse = (text) => { input.value = ''; tell(text, true); };

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 10 * 1024 * 1024) {
                refuse('Choose a JPG, PNG or WebP photo, up to 10 MB.');
                return;
            }
            const reader = new FileReader();
            reader.onload = () => {
                picture.onload = () => {
                    if (Math.min(picture.naturalWidth, picture.naturalHeight) < 64) {
                        refuse('The photo must be at least 64 pixels wide and high.');
                        return;
                    }
                    tell('JPG, PNG or WebP, up to 10 MB', false);
                    dialog.showModal();
                    center();
                };
                picture.onerror = () => refuse('This photo cannot be opened. Try another one.');
                picture.src = reader.result;
            };
            reader.readAsDataURL(file);
        });

        /* Mouse, touch and two-finger zoom */
        const spread = () => { const [a, b] = [...fingers.values()]; return Math.hypot(a.x - b.x, a.y - b.y); };
        stage.addEventListener('pointerdown', (event) => {
            stage.setPointerCapture(event.pointerId);
            fingers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        });
        stage.addEventListener('pointermove', (event) => {
            const last = fingers.get(event.pointerId);
            if (!last) return;
            const before = fingers.size === 2 ? spread() : 0;
            const s = scale() * fingers.size;
            x -= (event.clientX - last.x) / s;
            y -= (event.clientY - last.y) / s;
            fingers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            if (before) zoom.value = Number(zoom.value) * (spread() / before);
            draw();
        });
        ['pointerup', 'pointercancel'].forEach((name) => stage.addEventListener(name, (event) => fingers.delete(event.pointerId)));
        stage.addEventListener('wheel', (event) => {
            event.preventDefault();
            zoom.value = Number(zoom.value) * Math.exp(-event.deltaY / 500);
            draw();
        }, { passive: false });
        stage.addEventListener('keydown', (event) => {
            const step = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
            if (!step) return;
            event.preventDefault();
            x -= (step[0] * 10) / scale();
            y -= (step[1] * 10) / scale();
            draw();
        });
        zoom.addEventListener('input', draw);
        window.addEventListener('resize', () => { if (dialog.open) draw(); });
        dialog.querySelector('[data-crop-reset]').addEventListener('click', center);
        // Closing without saving keeps the old photo.
        dialog.addEventListener('close', () => { fingers.clear(); if (!form.dataset.sending) input.value = ''; });

        dialog.querySelector('[data-crop-save]').addEventListener('click', () => {
            const canvas = Object.assign(document.createElement('canvas'), { width: SIZE, height: SIZE });
            const brush = canvas.getContext('2d');
            const side = stage.clientWidth / scale();
            brush.fillStyle = '#FFFFFF';
            brush.fillRect(0, 0, SIZE, SIZE);
            brush.imageSmoothingQuality = 'high';
            brush.drawImage(picture, x - side / 2, y - side / 2, side, side, 0, 0, SIZE, SIZE);
            canvas.toBlob((blob) => {
                const files = new DataTransfer();
                files.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                input.files = files.files;
                form.dataset.sending = '1';
                dialog.close();
                form.requestSubmit();
                delete form.dataset.sending;
            }, 'image/jpeg', 0.9);
        });
    });
    all('[data-count]').forEach((area) => {
        const note = document.getElementById(area.getAttribute('aria-describedby'));
        area.addEventListener('input', () => { note.textContent = `${area.maxLength - area.value.length} characters left`; });
    });

    // Live Fonepay payment test: render only the metadata returned by the QR/status endpoints.
    const fpMake = document.getElementById('fp-make');
    const fpRemarks = document.getElementById('fp-remarks');
    if (fpRemarks) fpRemarks.addEventListener('input', () => { fpRemarks.value = fpRemarks.value.replace(/[^A-Za-z0-9]/g, ''); });
    if (fpMake) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const out = document.getElementById('fp-out');
        const qrBox = document.getElementById('fp-qr');
        const statusBox = document.getElementById('fp-status');
        const fpCheck = document.getElementById('fp-check');
        const amountValue = document.getElementById('fp-amount-value');
        const orderValue = document.getElementById('fp-order-value');
        const remarksValue = document.getElementById('fp-remarks-value');
        const expiryValue = document.getElementById('fp-expiry');
        let timer = null;
        let expiryTimer = null;
        let expiresAt = 0;
        let activeStatusUrl = '';
        let activeReference = '';
        let checking = false;

        const setStatus = (message, state) => {
            statusBox.textContent = message;
            statusBox.dataset.state = state || 'waiting';
        };

        const formatAmount = (value) => {
            const amount = Number(value);
            if (!Number.isFinite(amount)) return '—';
            return 'Rs ' + amount.toLocaleString('en-NP', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        const formatCountdown = (seconds) => {
            const minutes = Math.floor(seconds / 60);
            const remainder = seconds % 60;
            return String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
        };

        const stopExpiry = () => {
            if (expiryTimer) clearTimeout(expiryTimer);
            expiryTimer = null;
            expiresAt = 0;
        };

        const updateExpiry = () => {
            if (!expiryValue || !expiresAt) return;
            const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
            expiryValue.textContent = formatCountdown(remaining);
            if (remaining > 0) {
                expiryTimer = setTimeout(updateExpiry, 1000);
            } else {
                expiryValue.textContent = '00:00 · checking';
            }
        };

        const poll = async (statusUrl, reference) => {
            if (checking || !statusUrl || !reference) return;
            checking = true;
            if (timer) clearTimeout(timer);
            try {
                const response = await fetch(statusUrl + '?reference=' + encodeURIComponent(reference), {
                    headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin'
                });
                const data = await response.json();
                if (data.order_id && orderValue) orderValue.textContent = String(data.order_id);

                if (data.status === 'paid') {
                    stopExpiry();
                    if (expiryValue) expiryValue.textContent = 'Stopped · paid';
                    setStatus('Paid · payment verified by Fonepay', 'paid');
                    if (fpCheck) fpCheck.hidden = true;
                    return;
                }
                if (data.status === 'expired') {
                    stopExpiry();
                    if (expiryValue) expiryValue.textContent = '00:00';
                    setStatus('Expired · create a new QR', 'expired');
                    if (fpCheck) fpCheck.hidden = true;
                    return;
                }
                if (data.status === 'not_found') {
                    stopExpiry();
                    setStatus('Payment reference not found', 'error');
                    if (fpCheck) fpCheck.hidden = true;
                    return;
                }

                setStatus('Waiting for payment…', 'waiting');
                timer = setTimeout(() => poll(statusUrl, reference), 2200);
            } catch (error) {
                setStatus('Could not check right now. Retrying…', 'waiting');
                timer = setTimeout(() => poll(statusUrl, reference), 3000);
            } finally {
                checking = false;
            }
        };

        if (fpCheck) fpCheck.addEventListener('click', () => {
            setStatus('Checking payment with Fonepay…', 'waiting');
            poll(activeStatusUrl, activeReference);
        });

        fpMake.addEventListener('click', () => {
            const amount = parseFloat(document.getElementById('fp-amount').value);
            const orderId = document.getElementById('fp-order').value.trim();
            const remarks = document.getElementById('fp-remarks').value.trim();
            if (remarks && !/^[A-Za-z0-9]{1,25}$/.test(remarks)) { toast('Remarks: letters and numbers only, up to 25'); return; }
            if (!(amount >= 1)) { toast('Enter an amount of at least Rs 1'); return; }

            if (timer) clearTimeout(timer);
            stopExpiry();
            activeStatusUrl = '';
            activeReference = '';
            if (amountValue) amountValue.textContent = '—';
            if (orderValue) orderValue.textContent = '—';
            if (remarksValue) remarksValue.textContent = '—';
            if (expiryValue) expiryValue.textContent = '—';
            if (fpCheck) fpCheck.hidden = true;
            qrBox.innerHTML = '';
            fpMake.disabled = true;
            setStatus('Creating QR…', 'waiting');
            out.hidden = false;

            fetch(fpMake.dataset.qrUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                body: JSON.stringify({ amount, order_id: orderId || null, remarks: remarks || null }),
            })
                .then(async (response) => ({ ok: response.ok, body: await response.json() }))
                .then(({ ok, body }) => {
                    fpMake.disabled = false;
                    if (!ok || !body.qr) {
                        setStatus(body.error || body.message || 'Could not create the QR.', 'error');
                        return;
                    }

                    if (amountValue && body.amount !== undefined && body.amount !== null) amountValue.textContent = formatAmount(body.amount);
                    if (orderValue && body.order_id) orderValue.textContent = String(body.order_id);
                    if (remarksValue && body.remarks) remarksValue.textContent = String(body.remarks);

                    qrBox.innerHTML = '';
                    if (window.QRCode) {
                        new window.QRCode(qrBox, { text: body.qr, width: 220, height: 220, correctLevel: window.QRCode.CorrectLevel.M });
                    } else {
                        qrBox.textContent = body.qr;
                    }

                    const lifetime = Number(body.expires_in);
                    if (Number.isFinite(lifetime) && lifetime > 0) {
                        expiresAt = Date.now() + lifetime * 1000;
                        updateExpiry();
                    }

                    setStatus('Waiting for payment…', 'waiting');
                    activeStatusUrl = fpMake.dataset.statusUrl;
                    activeReference = body.reference;
                    if (fpCheck) fpCheck.hidden = false;
                    poll(activeStatusUrl, activeReference);
                })
                .catch(() => {
                    fpMake.disabled = false;
                    setStatus('Network error. Try again.', 'error');
                });
        });
    }

    window.ARTHIXPAYDashboard = { toast };
})();

/* Speed helpers ------------------------------------------------------------------ */
(function () {
    // 1. Sign in to Fonepay in the background as soon as the gateway page opens,
    //    so pressing "Create QR" is one quick call instead of a full login.
    const make = document.getElementById('fp-make');
    const token = document.querySelector('meta[name="csrf-token"]');
    if (make && token && make.dataset.qrUrl) {
        const url = make.dataset.qrUrl.replace(/test-qr$/, 'warm');
        setTimeout(() => {
            fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token.content, 'Accept': 'application/json' }, credentials: 'same-origin', keepalive: true }).catch(() => {});
        }, 150);
    }

    // 2. Show that something is happening the moment a link is pressed, so pages feel instant.
    const bar = document.createElement('div');
    bar.className = 'nav-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    document.addEventListener('click', (e) => {
        const a = e.target.closest && e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== '_self') return;
        const u = new URL(a.href, location.href);
        if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search) || a.hasAttribute('download')) return;
        document.documentElement.classList.add('is-navigating');
    });
    window.addEventListener('pageshow', () => document.documentElement.classList.remove('is-navigating'));
})();
