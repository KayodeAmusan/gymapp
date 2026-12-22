# Auracle · Email and SMS setup

Member alerts are off at installation. The administrator can select channels for six events under Notifications. Staff login codes, invitation links and password recovery use the existing mail configuration independently.

## Private server settings

Use the server-side Laravel .env file outside the public directory. Never send credentials through chat, source control, React, WordPress or screenshots. Use separate staging credentials and test recipients. Save a backup of the database and APP_KEY before upgrading. Deploy the new assets and PHP together, install the locked dependencies and run php artisan migrate --force.

| Environment variable | Value |
| --- | --- |
| APP_URL | The HTTPS portal origin |
| MAIL_MAILER | smtp |
| MAIL_HOST, MAIL_PORT, MAIL_SCHEME | Values from the mail provider for a secure SMTP connection |
| MAIL_USERNAME, MAIL_PASSWORD | Mailbox credentials stored privately |
| MAIL_FROM_ADDRESS, MAIL_FROM_NAME | Authorised sender address and gym name |
| MEMBER_EMAIL_ENABLED | true after mail setup |
| BULKSMS_NIGERIA_API_KEY | Private token from [BulkSMS Nigeria API settings](https://www.bulksmsnigeria.com/app/api-settings) |
| BULKSMS_NIGERIA_SENDER_ID | Approved sender, 1–11 characters including at least one letter |
| BULKSMS_NIGERIA_GATEWAY | direct-refund by default. Use corporate or direct-corporate only if approved for the account |
| MEMBER_SMS_ENABLED | true after the token, sender, wallet balance and recipient consent are confirmed |

The [BulkSMS Nigeria API documentation](https://www.bulksmsnigeria.com/api-documentation) describes the v2 send endpoint and gateway choices. The portal uses HTTPS POST with bearer authentication. It normalises Nigerian mobile numbers such as 080… and +23480… to the country-code form. Each request targets one recipient. Provider charges apply. Keep the token private and replace it if exposed.

## Scheduler on cPanel

After changing settings, run php artisan config:cache and php artisan schedule:list from the portal directory. Use the existing Laravel scheduler if already installed for billing. Otherwise add one cPanel cron job every minute, replacing both paths with the hosting account's actual paths.

```sh
/usr/bin/php /home/ACCOUNT/portal/artisan schedule:run
```

Keep the existing payment queue worker running. The scheduler processes up to 50 pending alerts per minute and checks for upcoming expirations hourly. Confirm that the host allows cron, outbound HTTPS, SMTP and Laravel's scheduler commands. Configured means server settings are present. It does not verify credentials or provider connectivity.

## Operating rules

- Email membership updates are selected by default in member profiles. SMS requires explicit opt-in. Existing members start with SMS off. Reception should obtain agreement before enabling it for a walk-in. Members can change both in Profile.
- In Notifications, select email and SMS independently for registration, payment, activation, renewal, expiry and low visits. The initial thresholds are three calendar days before expiry in branch time and two remaining visits. The thresholds can be changed. A new paid plan may trigger separate payment and membership messages.
- Each event is recorded once per eligible channel and subscription, with a one-time welcome per account. An early renewal suppresses the old term's expiry reminder. Already queued items are rechecked for changed contact details and preferences. No retrospective welcome or payment messages are sent when channels are enabled.
- Accepted means the provider accepted the submission. Final handset delivery and inbox placement are unverified. Review SMS message IDs in the provider dashboard. Rate limits get two retries after five and ten minutes. Check ambiguous outcomes with the provider before resending. Rejected or skipped messages are not automatically retried.
- Test on staging with a controlled, opted-in recipient before launch. Verify registration, payment, renewal, expiry and low visits. Check provider records, message costs and the member's opt-out. Disabling a channel prevents subsequent sends. Local verification used simulated providers only.
