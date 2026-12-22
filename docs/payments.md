# Payments and reconciliation

Set the merchant name and credentials for the organisation authorised to take payments. Both online providers are disabled by default. Agree on payout reconciliation, customer support and refunds before enabling live payments.

## Selecting a gateway

The super administrator opens Payments → Manage providers and selects Paystack, Flutterwave, both or neither for the branch. The host must separately enable and configure each integration. A branch selection cannot enable an unconfigured gateway. With both available, members choose under My membership → Subscriptions after requesting a paid plan. The hosted checkout handles card details. A pending attempt can be resumed or rechecked. A verified failure permits another provider. A complimentary plan still requires an administrator.

## Staging checklist

1. Use the Laravel migrations in this release. For an existing installation, preserve APP_KEY, private files and existing data. Back up and run php artisan migrate --force. Use a distinct staging database, HTTPS origin, stable APP_URL, trusted mail transport, database cache and QUEUE_CONNECTION=database. Build from the locked dependencies. Run php artisan config:cache after protected environment changes.
2. Start with test accounts. Set BILLING_MERCHANT, PAYSTACK_ENABLED and/or FLUTTERWAVE_ENABLED. Store secrets only in the server environment outside public roots. Never provide them to React, WordPress, source control or chat.
3. Paystack uses PAYSTACK_SECRET_KEY. Configure https://YOUR-PORTAL/hooks/paystack. For timestamped Paystack-Signature events set PAYSTACK_WEBHOOK_SECRET to the separate full webhook signing secret. With this variable empty only the legacy x-paystack-signature is accepted. Keep server time synchronised.
4. Flutterwave Standard v3 uses FLUTTERWAVE_SECRET_KEY and FLUTTERWAVE_SECRET_HASH. Set the same strong secret hash in the v3 dashboard for https://YOUR-PORTAL/hooks/flutterwave. This adapter expects the v3 verif-hash header. Do not enable a different webhook format without testing an adapter for it.
5. Check whether the temporary account already has webhook destinations. Do not displace another application's handler. Coordinate a supported event routing arrangement first. The portal only recognises its own AU- references.
6. Run Laravel scheduler and a queue worker. On shared hosting use a cron entry for each command every minute with actual absolute paths and a non-overlapping worker lock. Confirm command availability and minimum interval with the host.

```sh
/usr/bin/php /path/to/portal/artisan schedule:run
/usr/bin/flock -n /path/to/private/worker.lock /usr/bin/php /path/to/portal/artisan queue:work database --stop-when-empty --max-time=45 --timeout=25 --tries=4
```

7. In each provider's test environment, run successful, failed, abandoned and duplicate flows, delayed webhooks and a browser return without a webhook. Verify the customer email, reference, exact two-decimal NGN amount and currency. Check the receipt, net totals, scheduled renewal and member access. Repeat in a controlled live acceptance test only after merchant approval. No external test or live debit was run here.

## Verification and exceptions

A callback is only a prompt to check. Webhooks queue verification and the scheduler checks pending attempts every five minutes, at most 30 each pass, with a minimum ten-minute gap per previously checked charge. Monitor pending age, job failures and retries. The server checks the provider API before recording activation. Database locks, unique transaction IDs and one receipt per subscription protect against repeated activation. The receipt is a downloadable HTML record suitable for printing to PDF.

For failed attempts check provider records before retrying. If the checkout is still pending, use Check payment. If a provider cannot resolve the reference, or a mismatch, changed membership or second successful charge produces a review state, keep access unchanged and have finance reconcile the provider statement against the Auracle reference. Exceptional cases need operator review. The portal has no override to mark a mismatched online charge as paid.

Reception and administrators can record already verified cash or bank transfers using a unique slip or transfer reference and exact amount. They must independently confirm the funds. Record completed refunds in Payments with the original charge, refund reference and reason. This does not transfer funds or automatically cancel a membership. Net collections deduct recorded refunds on the recording date. Review the member's entitlement separately.

Before changing merchant keys, clear open checkouts and reconcile outstanding events. Keep an accounting export and preserve the original merchant on historical payments. Each installation uses one set of merchant credentials per gateway. The portal does not split or forward funds.

## Provider documentation

- [Paystack transactions](https://paystack.com/docs/api/transaction/)
- [Paystack webhook verification](https://paystack.com/docs/payments/webhooks/)
- [Flutterwave hosted checkout](https://developer.flutterwave.com/docs/collections-inflow/flutterwave-standard)
- [Flutterwave verification by reference](https://developer.flutterwave.com/api/transactions/verify-transaction-with-tx-ref)
- [Flutterwave v3 webhooks](https://developer.flutterwave.com/docs/webhooks)

## Flutterwave testing

The Standard integration uses the server secret key. It does not require a public or encryption key in the browser. A test secret enables the test checkout notice and permits the sandbox checkout host. Keep credentials out of Git and use an independent webhook hash. Confirm that a verified test transaction creates one receipt and that repeating the callback leaves the receipt count unchanged.
