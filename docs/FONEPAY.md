# Fonepay integration status

Fonepay and FoneBiz are displayed as planned payment methods in this repository. This build does not authenticate to the FoneBiz corporate portal, collect FoneBiz or bank-app passwords, scrape private portal endpoints, create real Fonepay QR codes, or confirm real transfers.

## What is required before a live integration

A live integration must be based on Fonepay's approved merchant API and credentials specifically issued for that integration. Obtain the current provider documentation and written authorization, then implement and independently review:

- provider-side authentication and credential rotation;
- signed callbacks or another provider-authoritative transaction confirmation;
- amount, merchant, reference, and currency validation;
- replay protection, idempotency, and duplicate-transaction prevention;
- reconciliation and auditable transaction records;
- rate limits, monitoring, error handling, and incident procedures.

Do not ask merchants for their personal bank-app, FoneBiz portal, or one-time-password credentials. Do not disable or bypass multi-factor authentication.

## QR polling and scheduled commands

Do not configure a Fonepay polling or session-warming cron job unless the corresponding provider-approved integration has been implemented, tested, and reviewed. The command names mentioned in an external ZIP or another build are not proof that those commands exist in this repository.

## Bank payments

Saving an API key is only configuration storage. It does not connect to a bank, create a payment, or confirm that a transfer has arrived. Bank payments must remain unavailable until an approved bank API or a controlled, auditable bank-transfer verification process is implemented.

## Other providers

eSewa and Khalti remain planned/not available in this build.
