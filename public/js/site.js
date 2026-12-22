/* ARTHIXPAY website. No libraries. Every part of the page still reads without this file. */
(() => {
    'use strict';

    /* QR code ------------------------------------------------------------
       Version 4 (33 x 33), error correction level L, byte mode, mask 0.
       Holds up to 78 bytes, which is enough for the sample on the homepage. */
    const qrPath = (text) => {
        const SIZE = 33, DATA = 80, ECC = 20;
        const bytes = new TextEncoder().encode(text);
        if (bytes.length > 78) throw new RangeError('Text is too long for this QR size.');

        // Data bits: mode, length, text, terminator, padding.
        let bits = '0100' + bytes.length.toString(2).padStart(8, '0');
        bytes.forEach((byte) => { bits += byte.toString(2).padStart(8, '0'); });
        bits += '0000';
        const words = bits.match(/.{8}/g).map((chunk) => parseInt(chunk, 2));
        for (let i = 0; words.length < DATA; i++) words.push(i % 2 ? 0x11 : 0xEC);

        // Reed-Solomon error correction over GF(256).
        const multiply = (a, b) => {
            let result = 0;
            for (let i = 7; i >= 0; i--) {
                result = (result << 1) ^ ((result >>> 7) * 0x11D);
                if ((b >>> i) & 1) result ^= a;
            }
            return result;
        };
        const divisor = new Array(ECC).fill(0);
        divisor[ECC - 1] = 1;
        for (let i = 0, root = 1; i < ECC; i++, root = multiply(root, 2)) {
            for (let j = 0; j < ECC; j++) {
                divisor[j] = multiply(divisor[j], root) ^ (divisor[j + 1] || 0);
            }
        }
        const remainder = new Array(ECC).fill(0);
        words.forEach((word) => {
            const factor = word ^ remainder.shift();
            remainder.push(0);
            divisor.forEach((value, i) => { remainder[i] ^= multiply(value, factor); });
        });
        const stream = words.concat(remainder);

        // Fixed patterns. null means the cell is still free for data.
        const grid = Array.from({ length: SIZE }, () => new Array(SIZE).fill(null));
        const set = (x, y, dark) => { if (x >= 0 && y >= 0 && x < SIZE && y < SIZE) grid[y][x] = dark; };
        for (let i = 0; i < SIZE; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
        [[3, 3], [SIZE - 4, 3], [3, SIZE - 4]].forEach(([cx, cy]) => {
            for (let dy = -4; dy <= 4; dy++) {
                for (let dx = -4; dx <= 4; dx++) {
                    const ring = Math.max(Math.abs(dx), Math.abs(dy));
                    set(cx + dx, cy + dy, ring !== 2 && ring !== 4);
                }
            }
        });
        for (let dy = -2; dy <= 2; dy++) {
            for (let dx = -2; dx <= 2; dx++) set(26 + dx, 26 + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
        }

        // Format information for level L with mask 0.
        const format = 0b111011111000100;
        const bit = (i) => ((format >>> i) & 1) === 1;
        for (let i = 0; i < 6; i++) set(8, i, bit(i));
        set(8, 7, bit(6)); set(8, 8, bit(7)); set(7, 8, bit(8));
        for (let i = 9; i < 15; i++) set(14 - i, 8, bit(i));
        for (let i = 0; i < 8; i++) set(SIZE - 1 - i, 8, bit(i));
        for (let i = 8; i < 15; i++) set(8, SIZE - 15 + i, bit(i));
        set(8, SIZE - 8, true);

        // Data runs in a zigzag from the bottom right corner.
        let index = 0;
        for (let right = SIZE - 1; right >= 1; right -= 2) {
            if (right === 6) right = 5;
            for (let step = 0; step < SIZE; step++) {
                for (let j = 0; j < 2; j++) {
                    const x = right - j;
                    const y = ((right + 1) & 2) === 0 ? SIZE - 1 - step : step;
                    if (grid[y][x] !== null) continue;
                    const dark = index < stream.length * 8 && ((stream[index >>> 3] >>> (7 - (index & 7))) & 1) === 1;
                    grid[y][x] = dark !== ((x + y) % 2 === 0);
                    index++;
                }
            }
        }

        // One rectangle for each run of dark cells.
        return grid.map((row, y) => {
            const line = row.map(Number).join('');
            return [...line.matchAll(/1+/g)].map(({ 0: run, index: x }) => `M${x} ${y}h${run.length}v1H${x}z`).join('');
        }).join('');
    };

    const sampleText = (amount) => `ARTHIXPAY sample. Not a real payment. Order 1042, NPR ${amount}`;

    // Lets the build check import the QR code without a browser.
    if (typeof document === 'undefined') {
        module.exports = { qrPath, sampleText };
        return;
    }

    document.documentElement.classList.add('js');
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];

    /* Mobile menu -------------------------------------------------------- */
    const menuButton = document.querySelector('.menu-button');
    const nav = document.querySelector('.site-nav');
    const setMenu = (open) => {
        if (!nav) return;
        nav.classList.toggle('is-open', open);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.querySelector('span').textContent = open ? 'Close' : 'Menu';
    };
    menuButton?.addEventListener('click', () => setMenu(!nav.classList.contains('is-open')));
    nav?.addEventListener('click', (event) => { if (event.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav?.classList.contains('is-open')) {
            setMenu(false);
            menuButton.focus();
        }
    });

    /* Mark the section being read in the header and the docs menu --------- */
    const sectionLinks = new Map();
    all('.nav-links a[href*="#"], .docs-nav a').forEach((link) => {
        const section = document.getElementById(link.hash.slice(1));
        if (section) sectionLinks.set(section, link);
    });
    if (sectionLinks.size) {
        let queued = false;
        const mark = () => {
            queued = false;
            const line = window.innerHeight * 0.35;
            sectionLinks.forEach((link, section) => {
                const box = section.getBoundingClientRect();
                if (box.top <= line && box.bottom > line) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
        };
        window.addEventListener('scroll', () => {
            if (!queued) { queued = true; requestAnimationFrame(mark); }
        }, { passive: true });
        mark();
    }

    /* Sample checkout ---------------------------------------------------- */
    const sample = document.querySelector('[data-sample]');
    if (sample) {
        const input = sample.querySelector('#sample-amount');
        const status = sample.querySelector('[data-sample-status]');
        const toggle = sample.querySelector('[data-sample-toggle]');
        let timer = null;
        const setPaid = (paid) => {
            sample.dataset.state = paid ? 'paid' : 'pending';
            status.textContent = paid ? '"paid"' : '"pending"';
        };
        // Changes between pending and paid every 2 seconds until it is paused.
        const play = (on) => {
            clearInterval(timer);
            timer = on ? setInterval(() => setPaid(sample.dataset.state !== 'paid'), 2000) : null;
            sample.toggleAttribute('data-paused', !on);
            toggle.textContent = on ? 'Pause sample' : 'Play sample';
        };
        const draw = () => {
            const amount = Number(input.value) || 0;
            sample.querySelector('[data-sample-amount]').textContent = amount;
            sample.querySelector('.sample-qr path').setAttribute('d', qrPath(sampleText(amount)));
            setPaid(false);
            if (timer) play(true);
        };
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').replace(/^0+/, '');
            draw();
        });
        input.addEventListener('blur', () => {
            if (!input.value) { input.value = '1250'; draw(); }
        });
        toggle.addEventListener('click', () => play(!timer));
        draw();
        play(!window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    /* Live demo page: a pretend checkout. Nothing leaves the browser. ------- */
    const demo = document.querySelector('[data-demo]');
    if (demo) {
        const SECONDS = 15 * 60;
        const part = (name) => demo.querySelector(`[data-demo-${name}]`);
        const input = demo.querySelector('#demo-amount');
        const ends = all('[data-demo-end]', demo);
        const rupees = (value) => `Rs ${value.toLocaleString('en-IN')}.00`;
        const read = () => Number(input.value.replace(/\D/g, '').slice(0, 6));
        let amount = 1250, deadline = 0, delay = null;

        const draw = () => {
            part('sum').textContent = rupees(amount);
            part('step').textContent = 'payment created';
            part('hook').textContent = JSON.stringify({
                id: part('payment').textContent, status: 'pending', amount, currency: 'NPR', order_id: part('order').textContent,
            }, null, 2);
            demo.querySelector('.demo-qr path').setAttribute('d', qrPath(`ARTHIXPAY demo. Not a real payment. NPR ${amount}`));
        };
        const setState = (state) => {
            demo.dataset.state = state;
            input.readOnly = state !== 'waiting';
            ends.forEach((button) => { button.disabled = state !== 'waiting'; });
            part('status').textContent = state === 'checking' ? 'Checking the payment' : 'Waiting for your payment';
            const done = state !== 'waiting' && state !== 'checking';
            part('wait').hidden = done;
            part('result').hidden = !done;
        };
        const start = () => {
            const id = Math.random().toString(36).slice(2, 10).padEnd(8, '0');
            clearTimeout(delay);
            part('party').replaceChildren();
            deadline = 0;
            part('order').textContent = `DEMO-${id.slice(0, 4).toUpperCase()}`;
            part('payment').textContent = `pay_test_${id}`;
            setState('waiting');
            draw();
        };
        // Party poppers from both lower corners: paper pieces and curled ribbons, gone after about 4 seconds.
        const celebrate = () => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const party = part('party');
            const { width, height } = party.getBoundingClientRect();
            const colours = ['#009F8B', '#0BC65B', '#F3B544', '#7FD8C6', '#E8715C'];
            const between = (low, high) => low + Math.random() * (high - low);
            for (let i = 0; i < (width < 420 ? 42 : 70); i++) {
                const side = i % 2 ? 1 : -1; // 1 starts on the left and flies right
                const ribbon = i % 7 === 0;
                const piece = document.createElement('span');
                piece.style.color = colours[i % colours.length];
                piece.style.left = side === 1 ? '0' : '100%';
                if (ribbon) {
                    piece.innerHTML = '<svg viewBox="0 0 20 64" width="20" height="64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"><path d="M10 3c10 6 10 10 0 15s-10 9 0 14 10 9 0 14-10 9 0 15"/></svg>';
                } else {
                    piece.className = i % 3 ? 'is-paper' : 'is-dot';
                }
                party.append(piece);
                const x = side * between(0.04, 0.62) * width;
                const peak = -between(0.5, 0.98) * height;
                const turn = between(-540, 540);
                piece.animate([
                    { transform: 'translate(0, 0) rotate(0) scale(.4)', opacity: 1, easing: 'cubic-bezier(.12, .7, .3, 1)' },
                    { transform: `translate(${x * 0.85}px, ${peak}px) rotate(${turn * 0.5}deg) scale(1)`, opacity: 1, offset: 0.3, easing: 'cubic-bezier(.45, 0, .8, .6)' },
                    { opacity: 1, offset: 0.8 },
                    { transform: `translate(${x * 1.1 + between(-30, 30)}px, 70px) rotate(${turn}deg) scale(1)`, opacity: 0 },
                ], { duration: between(2600, 4000), delay: between(150, 420), fill: 'both' }).finished.then(() => piece.remove(), () => {});
            }
        };
        const finish = (state) => {
            const received = state === 'review' ? Math.max(1, amount - Math.ceil(amount * 0.1)) : amount;
            const [title, text] = {
                paid: ['Payment received', `${rupees(amount)} is confirmed. The shop can complete the order.`],
                failed: ['Payment failed', 'The payment did not go through. The customer can try again.'],
                review: received === amount
                    ? ['Payment needs a check', 'The amount does not match the order. The shop checks it by hand.']
                    : ['Wrong amount', `The customer sent ${rupees(received)}, but the order is ${rupees(amount)}. The shop checks it by hand.`],
                expired: ['Time ran out', 'The QR is no longer valid. The shop creates a new payment.'],
                cancelled: ['Back to the shop', 'The customer left without paying. The payment stays pending until its time runs out.'],
            }[state];
            part('title').textContent = title;
            part('text').textContent = text;
            part('step').textContent = state === 'cancelled' ? 'still pending, no webhook' : 'webhook received';
            if (state !== 'cancelled') part('hook').textContent = JSON.stringify({
                id: `evt_test_${part('payment').textContent.slice(9)}`,
                type: state === 'paid' ? 'payment.succeeded' : `payment.${state}`,
                data: { id: part('payment').textContent, status: state, amount, order_id: part('order').textContent },
            }, null, 2);
            setState(state);
            if (state === 'paid') celebrate();
            part('title').focus({ preventScroll: true });
            // The result can end up behind the header after scrolling, so bring it back into view.
            if (part('title').getBoundingClientRect().top < 210) demo.querySelector('.demo-pay').scrollIntoView({ block: 'start' });
        };

        ends.forEach((button) => button.addEventListener('click', () => {
            const state = button.dataset.demoEnd;
            if (state === 'cancelled') { finish(state); return; }
            setState('checking');
            delay = setTimeout(() => finish(state), 1100);
        }));
        part('again').addEventListener('click', () => { start(); input.focus({ preventScroll: true }); });
        input.addEventListener('input', () => {
            const value = read();
            input.value = value ? value.toLocaleString('en-IN') : '';
            ends.forEach((button) => { button.disabled = !value; });
            if (value) { amount = value; draw(); }
        });
        input.addEventListener('blur', () => {
            if (read() || input.readOnly) return;
            input.value = amount.toLocaleString('en-IN');
            ends.forEach((button) => { button.disabled = false; });
        });
        setInterval(() => {
            // The clock starts when the demo is first seen.
            if (demo.dataset.state !== 'waiting' || (!deadline && !demo.offsetParent)) return;
            deadline ||= Date.now() + SECONDS * 1000;
            const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            part('left').textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
            part('bar').style.width = `${(left / SECONDS) * 100}%`;
            if (!left) finish('expired');
        }, 250);
        start();
    }

    /* Code colours: comments and strings only ---------------------------- */
    all('[data-highlight]').forEach((code) => {
        const source = code.textContent;
        const pattern = /^(\s*(?:#|\/\/).*)$|("(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|`(?:[^`\\]|\\.)*`)/gm;
        const output = document.createDocumentFragment();
        let last = 0;
        for (const match of source.matchAll(pattern)) {
            output.append(source.slice(last, match.index));
            const span = document.createElement('span');
            span.className = match[1] ? 'c-comment' : 'c-string';
            span.textContent = match[0];
            output.append(span);
            last = match.index + match[0].length;
        }
        output.append(source.slice(last));
        code.replaceChildren(output);
    });

    /* Code tabs ---------------------------------------------------------- */
    all('[data-tabs]').forEach((root) => {
        const tabs = all('[role="tab"]', root);
        const copy = root.querySelector('[data-copy]');
        const panelOf = (tab) => document.getElementById(tab.getAttribute('aria-controls'));
        const select = (tab) => {
            tabs.forEach((item) => {
                const active = item === tab;
                item.setAttribute('aria-selected', String(active));
                item.tabIndex = active ? 0 : -1;
                panelOf(item).hidden = !active;
            });
        };
        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => select(tab));
            tab.addEventListener('keydown', (event) => {
                const move = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (!move) return;
                event.preventDefault();
                const next = tabs[(i + move + tabs.length) % tabs.length];
                select(next);
                next.focus();
            });
        });
        copy.addEventListener('click', async () => {
            const active = tabs.find((tab) => tab.getAttribute('aria-selected') === 'true');
            try {
                await navigator.clipboard.writeText(panelOf(active).textContent.trim());
                copy.textContent = 'Copied';
            } catch {
                copy.textContent = 'Could not copy';
            }
            setTimeout(() => { copy.textContent = 'Copy'; }, 1800);
        });
    });

    /* Contact form: stop a double click from sending twice ---------------- */
    const form = document.querySelector('[data-contact]');
    if (form) {
        const button = form.querySelector('[type="submit"]');
        form.addEventListener('submit', () => {
            button.disabled = true;
            button.textContent = 'Sending';
        });
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            button.textContent = 'Send message';
        });
    }

    
    /* Warm likely same-origin page navigations without delaying clicks. */
    const prefetchedPages = new Set();
    const warmPage = (anchor) => {
        if (!anchor || anchor.hasAttribute('data-no-prefetch') || anchor.hasAttribute('download')
            || (anchor.target && anchor.target !== '_self') || anchor.closest('form')
            || navigator.connection?.saveData
            || /(^|-)2g$/.test(navigator.connection?.effectiveType || '')) return;
        let url;
        try { url = new URL(anchor.href, location.href); } catch { return; }
        if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol)
            || (url.pathname === location.pathname && url.search === location.search)
            || url.pathname === '/logout' || url.pathname.startsWith('/pay/')
            || prefetchedPages.has(url.href) || prefetchedPages.size >= 12) return;
        const hint = document.createElement('link');
        hint.rel = 'prefetch';
        hint.as = 'document';
        hint.href = url.href;
        document.head.append(hint);
        prefetchedPages.add(url.href);
    };
    document.addEventListener('pointerover', (event) => warmPage(event.target.closest('a[href]')), { passive: true });
    document.addEventListener('focusin', (event) => warmPage(event.target.closest('a[href]')));
})();
