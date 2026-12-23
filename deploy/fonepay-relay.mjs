#!/usr/bin/env node
// Tiny HTTPS relay for the FoneBiz (Fonepay) corporate portal.
//
// Fonepay silently drops connections from most cloud/Vercel IP ranges, so the
// Laravel app cannot reach corporate-kong.fonepay.com when hosted on Vercel.
// Run this relay on any machine whose IP CAN reach Fonepay (for example a
// Nepali ISP connection or a Nepal-hosted VPS), expose it over HTTPS, and
// point the app at it:
//
//   ARTHIXPAY_FONEPAY_PORTAL_BASE=https://relay.example.com/corporate
//
// Optional: require a shared secret header from the app:
//
//   RELAY_TOKEN=some-long-random-string node deploy/fonepay-relay.mjs
//   ARTHIXPAY_FONEPAY_RELAY_TOKEN=some-long-random-string   (on Vercel)
//
// Run locally:   PORT=8787 node deploy/fonepay-relay.mjs
// Health check:  GET /healthz
//
// The relay only forwards paths under /corporate/ to
// https://corporate-kong.fonepay.com. It never logs bodies, cookies or
// Authorization headers. Check the "Access Denied" WAF page if Fonepay blocks
// the relay IP; a clean Nepali IP usually works.

import http from 'node:http';
import https from 'node:https';

const PORT = Number(process.env.PORT || 8787);
const TOKEN = process.env.RELAY_TOKEN || '';
const UPSTREAM = 'corporate-kong.fonepay.com';
const PREFIX = '/corporate/';
const agent = new https.Agent({ keepAlive: true, maxSockets: 20 });
const HOP_BY_HOP = new Set([
    'connection', 'keep-alive', 'proxy-authenticate', 'proxy-authorization',
    'te', 'trailer', 'transfer-encoding', 'upgrade', 'host',
    'x-arthixpay-relay-token',
]);

const json = (res, status, payload) => {
    res.writeHead(status, { 'content-type': 'application/json' });
    res.end(JSON.stringify(payload));
};

// Log only method, path and outcome — never bodies, cookies or tokens.
const log = (...parts) => console.log(new Date().toISOString(), ...parts);

const server = http.createServer((req, res) => {
    let url;
    try {
        url = new URL(req.url || '/', 'http://relay.local');
    } catch (e) {
        json(res, 400, { message: 'Bad request' });
        return;
    }

    if (url.pathname === '/healthz') {
        res.writeHead(200, { 'content-type': 'text/plain' });
        res.end('ok');
        return;
    }

    if (TOKEN && req.headers['x-arthixpay-relay-token'] !== TOKEN) {
        log('401 token-rejected', req.method, url.pathname);
        json(res, 401, { message: 'Unauthorized' });
        return;
    }

    if (!url.pathname.startsWith(PREFIX) || url.pathname.includes('..')) {
        log('404 bad-path', req.method, url.pathname);
        json(res, 404, { message: 'Not found' });
        return;
    }

    const headers = {};
    for (const [key, value] of Object.entries(req.headers)) {
        if (value !== undefined && !HOP_BY_HOP.has(key.toLowerCase())) {
            headers[key] = value;
        }
    }
    headers.host = UPSTREAM;

    const upstream = https.request({
        host: UPSTREAM,
        port: 443,
        method: req.method,
        path: url.pathname + url.search,
        headers,
        agent,
        timeout: 45000,
    }, (up) => {
        const out = {};
        for (const [key, value] of Object.entries(up.headers)) {
            if (value !== undefined && !HOP_BY_HOP.has(key.toLowerCase())) {
                out[key] = value;
            }
        }
        log(up.statusCode || 502, 'upstream', req.method, url.pathname);
        res.writeHead(up.statusCode || 502, out);
        up.pipe(res);
    });

    upstream.on('timeout', () => upstream.destroy(new Error('Fonepay timed out')));
    upstream.on('error', (err) => {
        log(502, 'upstream-error', req.method, url.pathname, err.message);
        if (!res.headersSent) {
            json(res, 502, { message: 'Relay error: ' + err.message });
            return;
        }
        res.destroy(err);
    });

    req.pipe(upstream);
});

server.listen(PORT, () => {
    console.log(`Fonepay relay listening on http://0.0.0.0:${PORT} -> https://${UPSTREAM}${PREFIX}`);
});
