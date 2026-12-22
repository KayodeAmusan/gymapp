# Auracle Gym

[![Portal and theme checks](https://github.com/KayodeAmusan/gymapp/actions/workflows/checks.yml/badge.svg?branch=main)](https://github.com/KayodeAmusan/gymapp/actions/workflows/checks.yml)

A gym membership portal and companion WordPress website. Members can join online, choose a plan, pay, and show a single-use QR pass at reception. Staff can also register walk-ins, confirm payments, and check people in by name or membership number.

[Setup](#run-locally) · [API and data model](docs/architecture.md) · [Features](#features) · [WordPress](docs/wordpress.md) · [Deployment](docs/deployment.md) · [Testing](#testing)

![Soho24 Gym website with links to membership and sign-in](docs/images/website.png)

**Soho24 Gym** is the example brand. Change the name, colours, logo, contact information and portal copy from the super administrator's [branding editor](docs/branding.md). One installation shares a gym identity across its branches. The initial migration creates one branch.

## Features

| Area | What you can do |
| --- | --- |
| Accounts | Register online or at reception, invite staff, recover passwords, manage access and verify staff sign-ins by email. |
| Member records | Search by name, member number or exact email. Maintain a private photo, contact details, emergency contact and notification preferences. |
| Memberships | Create time-based plans and visit packs. Archive plans, request renewals, grant complimentary access, suspend or resume a term, and record reasons for visit adjustments. |
| [Payments](docs/payments.md) | Offer Paystack, Flutterwave or both. Verify online charges, record confirmed cash and bank transfers, download receipts, record completed refunds and review net collections. |
| [Attendance](docs/attendance.md) | Scan a single-use QR pass or check in manually. Enforce eligibility, suppress duplicate admissions and review visit history. |
| [Notifications](docs/notifications.md) | Configure email and opt-in BulkSMS Nigeria alerts for registration, payment, activation, renewal, upcoming expiry and low visit balances. |
| [Website](docs/wordpress.md) | Publish gym information, plans, a gallery, class timetable and contact options. Link registration and login to the configured portal. |
| Operations | Review audit records, schedule payment checks and reminders, and process queued jobs. |

<p align="center">
  <img src="docs/images/registration.png" width="32%" alt="Mobile registration screen">
  &nbsp;&nbsp;
  <img src="docs/images/membership.png" width="32%" alt="Demo membership showing ten visits remaining and the QR pass button">
</p>

## Pricing and the public website

Administrators can change a rate in **Plans → Edit price**. New orders use the revised rate. Existing subscriptions and pending payments retain their original price. A conflicting edit returns HTTP 409. Refresh the plan before trying again.

Set the HTTPS portal origin in **WordPress → Appearance → Customize → Site Identity**. Place `[auracle_prices]` in a Shortcode block on the `membership-packages` page and exclude that page from full-page caching. WordPress reads branch 1 from `GET /api/prices` on each page render. [WordPress setup and troubleshooting](docs/wordpress.md) covers the feed and fallback.

For a fresh **local or testing** database, run `php artisan db:seed --class=DemoPricingSeeder` after migration. The [sample catalogue](database/seeders/DemoPricingSeeder.php) requires an empty branch 1 and creates prices only. Amounts below are in naira.

| Term | Single | Couples | Family | Extra child, enquiry only |
| --- | ---: | ---: | ---: | ---: |
| 1 month | 50,000 | 60,000 | 70,000 | 40,000 |
| 3 months | 90,000 | 100,000 | 200,000 | 50,000 |
| 6 months | 100,000 | 200,000 | 350,000 | 70,000 |
| 1 year | 200,000 | 300,000 | 450,000 | 100,000 |
| Corporate annual, minimum 8, enquiry only | 100,000 | 200,000 | 300,000 | — |

An adult walk-in costs ₦4,000 for one visit. The example has 13 selectable options and seven enquiry-only rates. Registration is restricted to adults.

## Configuration for this release

| Area | Setup |
| --- | --- |
| Upgrade | Back up the database, preserve `APP_KEY`, run `php artisan migrate --force` and rebuild with `npm ci` and `npm run build`. Deploy the updated theme and public files, then refresh Laravel configuration and views. See [deployment](docs/deployment.md). |
| Staff access | Use `STAFF_EMAIL_OTP=false` only in an isolated non-production demo with fictional data. Production enforces email codes. Set `MAIL_MAILER=smtp`, host, port, credentials and sender, restore `STAFF_EMAIL_OTP=true`, refresh configuration and verify delivery before launch. |
| Privacy | Review [the preview notice](resources/views/privacy.blade.php) at `/privacy`. Confirm the operator, support address, purposes, retention and rights process before accepting real data. Registration and reception require adult confirmation and notice acknowledgement. Emergency contact is optional. Email and SMS updates require separate choices. The preview is not a compliance certification. |
| Payments | For Flutterwave v3 test checkout set `FLUTTERWAVE_ENABLED=true`, a test `FLUTTERWAVE_SECRET_KEY` and a separate `FLUTTERWAVE_SECRET_HASH`. Enable the provider for the branch and configure `/hooks/flutterwave`. [Payment setup](docs/payments.md) covers verification and Paystack. |
| Branding | Both sites include a matching default icon. Upload a favicon in [portal branding](docs/branding.md) to replace it across both sites. Copy `public/auracle-icon.png` and `public/favicon.ico` to the portal document root when deploying manually. |

## Who can do what?

| Role | Typical tasks |
| --- | --- |
| Member | Manage their own profile, request or renew a plan, pay, retrieve receipts and present a QR code. |
| Receptionist | Register walk-ins, locate members, request plans, record verified manual payments and process check-ins. |
| Gym administrator | Manage plans and member entitlements, adjust balances, record refunds and configure alerts. |
| Super administrator | Manage staff access, public branding and the branch's payment provider choices in addition to administrator duties. |

The WordPress administrator is a separate account. WordPress does not need access to the portal database or payment keys.

## Run locally

Use PHP 8.2 or a compatible newer version, Composer 2, Node.js 22.18 or compatible, and npm. Enable PDO SQLite, mbstring, OpenSSL, fileinfo, XML, cURL and GD with WebP support. Use PDO MySQL for a MySQL installation. Enable PHP ZIP or install an unzip utility so Composer can install the locked release archives efficiently.

The following commands use a POSIX shell or Git Bash and an empty local SQLite database.

```sh
git clone https://github.com/KayodeAmusan/gymapp.git
cd gymapp
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan auracle:owner
php artisan serve --host=127.0.0.1 --port=8000
```

Open [the local portal](http://127.0.0.1:8000/) and sign in with the owner you just created. The owner command prompts for a name, email and password. The default local mail transport writes staff codes and password links to `storage/logs/laravel.log`. Keep that file private. Use [registration](http://127.0.0.1:8000/register) in a separate browser profile to try the member experience.

**No default passwords or live accounts are included.** The example configuration keeps payment providers and membership alerts disabled. For a new installation, choose `GYM_BRANCH`, `GYM_TIMEZONE` and `GYM_CURRENCY` before migration. The defaults are Main branch, Africa/Lagos and NGN.

### Try a complete visit

1. As the owner, create a complimentary plan with ten visits.
2. Register a test member in another browser profile. Find the member as the owner and assign the complimentary plan.
3. As the member, open **My membership → Show QR code**. At reception, open **Attendance** and scan the pass or use manual search.
4. Confirm that the member has nine visits left. An immediate duplicate should not consume another visit. Use the [reception guide](docs/attendance.md) to check expiry and recovery behaviour.

## How it fits together

```mermaid
flowchart LR
  Visitor --> WP[WordPress website]
  WP -->|Public branding and prices| Portal[Laravel portal]
  WP -->|Join or sign in| UI[React interface]
  Member --> UI
  Staff --> UI
  UI -->|Session and CSRF| Portal
  Portal --> DB[(MySQL or SQLite)]
  Portal --> Files[Private storage]
  Portal -->|Checkout and verification| Gateway[Paystack or Flutterwave]
  Gateway -->|Webhook| Portal
  Jobs[Scheduler and worker] --> Portal
  Portal --> Mail[Email and BulkSMS Nigeria]
```

| Source | Purpose |
| --- | --- |
| [app](app) | Laravel controllers, models, billing, check-in, messaging and audit logic |
| [resources/js](resources/js) | React sign-in, dashboard, attendance, notifications and branding screens |
| [routes/web.php](routes/web.php) | Browser routes, session-based API and payment webhooks |
| [routes/console.php](routes/console.php) | Owner creation, reminders, alert delivery and charge reconciliation |
| [database/migrations](database/migrations) | Schema and incremental changes |
| [wordpress/auracle-gym](wordpress/auracle-gym) | Installable companion theme with bundled images, fonts and front-end assets |
| [tests/Feature](tests/Feature) | Portal, payment, notification, attendance and branding tests |

## Testing

Run these commands in an isolated development checkout with an application key, installed dependencies and no cached production configuration. PHPUnit uses in-memory SQLite and simulated providers.

```sh
npm run build
php vendor/bin/phpunit
php -l wordpress/auracle-gym/functions.php
php -l wordpress/auracle-gym/index.php
```

Use `npm run dev` alongside the Laravel server for frontend development. Production builds split the dashboard and QR scanner from the initial login bundle.

## Deployment and limits

Follow [the deployment guide](docs/deployment.md) for shared hosting, cron, backups and domain changes. Review [provider setup](docs/payments.md) and [message delivery](docs/notifications.md) before enabling real transactions or outbound communications.

- Check-in requires a connection to the portal. RFID, automatic door control and offline admission are outside this release.
- Recording a refund documents a completed action. It does not send money or revoke access.
- The portal supplies website prices. The sample timetable remains editorial content. The enquiry form opens the visitor's mail application.
- The included tests do not establish live payment settlement, email delivery, SMS delivery or physical camera compatibility.

See [third-party credits](docs/credits.md) for the website design, fonts, imagery and dependency notices.
