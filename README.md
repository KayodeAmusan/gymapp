# Auracle Gym

[![Portal and theme checks](https://github.com/KayodeAmusan/gymapp/actions/workflows/checks.yml/badge.svg?branch=main)](https://github.com/KayodeAmusan/gymapp/actions/workflows/checks.yml)

A gym membership portal and companion WordPress website. Members can join online, choose a plan, pay, and show a single-use QR pass at reception. Staff can also register walk-ins, confirm payments, and check people in by name or membership number.

[Setup](#run-locally) · [Seed the demo](#seed-the-demo) · [Dashboard](#reading-the-dashboard) · [Live chat and audit](#support-and-audit) · [API and data model](docs/architecture.md) · [Features](#features) · [WordPress](docs/wordpress.md) · [Deployment](docs/deployment.md) · [Testing](#testing)

![Soho24 Gym website with links to membership and sign-in](docs/images/website.png)

**Soho24 Gym** is the example brand. Change the name, colours, logo, contact information and portal copy from the super administrator's [branding editor](docs/branding.md). One installation shares a gym identity across its branches. The initial migration creates one branch.

## Features

| Area | What you can do |
| --- | --- |
| [Dashboard](#reading-the-dashboard) | Review upcoming renewals, lapsed memberships, visit trends, pending payments and net collections. Members see their own plan and renewal options. |
| [Support and audit](#support-and-audit) | Visitors and members chat with reception. Members send feedback and complaints to administrators. Filter staff actions by date, actor and action. |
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
  <img src="docs/images/member-renewal.png" width="32%" alt="Member view showing five days left, renewal price and recent visits">
  &nbsp;&nbsp;
  <img src="docs/images/admin-renewals.png" width="32%" alt="Admin dashboard showing upcoming renewals and the Not renewed tab">
</p>

## Reading the dashboard

- **Administrators** can open a member from **Overview → Renewals**. Upcoming lists the nearest expiries first. The 30-day and 7-day windows include today in the branch timezone. Select **Custom** for an inclusive date range. **Not renewed** starts with all past expiries, most recent first. A scheduled replacement removes the old term from follow-up. A pending payment alone leaves it on the list.
- **Members** see the expiry time, calendar days remaining and renewal price for an eligible dated plan. An early renewal shows the confirmed next term. Visit passes show their remaining balance and have no fixed renewal date. Renewal requires a request and payment where applicable.
- **Attendance** counts admissions over 7 or 30 calendar days. Recent attempts include declines. Open **Attendance history** for the full list, date and result filters. Staff can also see recent visits in a member record. Members see only their own attendance.
- **Net collections** show receipted payments less recorded refunds today and this month. Only administrators see these totals. Reception can check members in and review attendance.

## Support and audit

| Start here | Who handles it | What happens |
| --- | --- | --- |
| WordPress **Live chat** or the portal’s `/chat` page | Receptionists | Adult visitors can ask about joining without signing in. If reception is offline, the message stays in the inbox. An optional email lets staff follow up manually. |
| Member **Support → New message → Live chat** | Receptionists | The conversation stays with the member account across sign-ins. |
| Member **Support → New message → Feedback** | Branch administrators and super administrators | Members can suggest improvements and read staff replies in Support. |
| Member **Support → New message → Complaint** | Branch administrators and super administrators | The member and branch administrators share a private thread. Reception cannot open it. |
| Administrator **Audit log** | Branch administrators and super administrators | Filter by staff account, action and branch-local date. Check who replied, resolved a thread, processed a check-in or changed a membership. |

Receptionists use **Live chat**. Administrators use **Feedback & complaints** and can filter by type. **Awaiting staff** means the customer sent the latest message. A staff response changes the status to **Staff replied**. A new customer reply returns it to **Awaiting staff**. After replying, staff can select **Mark resolved**. A resolved thread remains readable and requires a new conversation for further questions.

[View the reception inbox](docs/images/chat-desk.png) · [View the audit log](docs/images/chat-audit.png)

### Configure live chat and staff access

1. **Upgrade the portal.** Back up the database and preserve `APP_KEY`. Follow the [deployment guide](docs/deployment.md) to install dependencies and build the assets with `npm ci` and `npm run build`. Run `php artisan migrate --force` to create [support_threads and support_messages](database/migrations/2026_12_22_000008_support.php). Refresh cached configuration, routes and views with `php artisan config:cache`, `php artisan route:cache` and `php artisan view:cache`.
2. **Configure the portal environment.** Set `APP_URL` to the portal’s HTTPS origin. The [example environment](.env.example) uses `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` minutes and `CACHE_STORE=database`. Use a distinct `SESSION_COOKIE` and `CACHE_PREFIX` for each installation. Set `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true` on HTTPS. Exclude portal pages and APIs from shared page caches.
3. **Connect WordPress.** Deploy the [companion theme](wordpress/auracle-gym). In **Appearance → Customize → Site Identity → HTTPS portal URL**, enter the origin, such as `https://members.example.org`. The theme adds `/chat` and opens it in a new tab. An empty or invalid origin hides the launcher. See [WordPress checks](docs/wordpress.md#live-chat).
4. **Invite staff.** As the super administrator, open **Team → Invite staff**. Give each person their own account. Assign a receptionist for chat and an administrator for feedback and complaints. The owner can also handle feedback and complaints. Check mail delivery for invitation links and staff sign-in codes. The local log mailer writes these to `storage/logs/laravel.log`.
5. **Open the reception inbox while on duty.** The portal uses HTTP polling and needs no separate WebSocket service. Visible inboxes refresh every five seconds, open conversations every four seconds and the sidebar count every 20 seconds. Reception appears online for up to 20 seconds after its last inbox refresh. Being signed in elsewhere in the portal does not signal availability.

**Visitor privacy.** Guest chat uses the current browser session and routes to branch 1. Losing that session ends access to the thread. The email is unverified and cannot restore chat access. The portal does not send automatic chat emails or SMS. Messages accept up to 2,000 characters. Message bodies and follow-up addresses are encrypted with the application key. Define retention rules before taking real enquiries.

**Audit scope.** Each event shows the time, account or System, action and affected record. Filter by `support.replied` or `support.resolved` and match the thread ID to the inbox. The [audit view](app/Http/Controllers/AuditController.php) also includes historical attendance from the check-in ledger. It excludes message bodies and visitor contact addresses. The record identifies the account used. It cannot establish who used a shared password, and it does not track every page view or protect against database edits.

### Verify the support workflow

Use separate browser profiles for a visitor, receptionist, member and administrator. The [dashboard seeder](#seed-the-demo) supplies a test member. Invite the receptionist separately.

1. As a visitor, open `/chat` and send a fictional enquiry. Reply from **Live chat** and confirm the visitor sees the reply without refreshing.
2. As the member, send feedback and a complaint. Check both appear in **Feedback & complaints** and neither appears in the reception inbox.
3. Reply to the complaint, mark it resolved and filter **Audit log** by staff account and action. Compare the thread IDs and timestamps.
4. Run `php vendor/bin/phpunit --filter SupportTest` to check browser-session isolation, role restrictions, encrypted storage and audit filtering.

## Pricing and the public website

Administrators can change a rate in **Plans → Edit price**. New orders use the revised rate. Existing subscriptions and pending payments retain their original price. A conflicting edit returns HTTP 409. Refresh the plan before trying again.

Set the HTTPS portal origin in **WordPress → Appearance → Customize → Site Identity**. Place `[auracle_prices]` in a Shortcode block on the `membership-packages` page and exclude that page from full-page caching. WordPress reads branch 1 from `GET /api/prices` on each page render. [WordPress setup and troubleshooting](docs/wordpress.md) covers the feed and fallback.

For prices alone, run `php artisan db:seed --class=DemoPricingSeeder` after migration on a fresh **local or testing** database. For a populated dashboard, [seed the demo](#seed-the-demo) instead. The [sample catalogue](database/seeders/DemoPricingSeeder.php) requires an empty branch 1 and creates prices only. Amounts below are in naira.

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
| Member | Manage their own profile, request or renew a plan, pay, retrieve receipts, present a QR code and contact staff through Support. |
| Receptionist | Register walk-ins, locate members, request plans, record verified manual payments, process check-ins and answer live chats. |
| Gym administrator | Manage plans and member entitlements, adjust balances, record refunds, configure alerts, handle feedback and complaints and review the audit log. |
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

## Seed the demo

Use a dedicated local database with `APP_ENV=local`, NGN as the branch currency and the example mail and payment settings. Follow [Run locally](#run-locally) through `php artisan auracle:owner`. Before registering members, run this command in the project root. If the development server is running, use another terminal.

```sh
php artisan db:seed --class=DemoDashboardSeeder
```

Enter a new 12–72 character password at the hidden prompt. The [dashboard seeder](database/seeders/DemoDashboardSeeder.php) creates the 20 sample prices if the catalogue is empty. It also works with the original [pricing seeder](database/seeders/DemoPricingSeeder.php) already installed. It generates fictional records locally without contacting a payment provider or sending notifications.

| Check immediately after seeding | Expected result |
| --- | --- |
| Owner → Overview | 35 members, including 24 active, 4 expired, 2 suspended and 5 pending |
| Renewals → Upcoming | 7 due in the 30-day window, including 1 in the 7-day window |
| Renewals → Not renewed | 4 lapsed memberships across all dates. Use Custom to narrow the list. |
| Attendance | 490 attempts, including 488 admissions and 2 declines |
| Payments | 30 simulated cash or transfer payments with receipts |

Sign in at [the local portal](http://127.0.0.1:8000/) with the owner account you created. In a separate browser profile, sign in as **`monthly@example.invalid`** using the password from the seeder prompt. This member has 17 admissions and a one-month plan expiring in five days. Check that **Renew** opens the matching plan and that the owner sees the same expiry. All dates move with the seeding date. The screenshots show an example deployment.

The command refuses production and databases with members or attendance. To repeat the walkthrough from scratch, point your local environment at another empty database, clear cached configuration with `php artisan config:clear`, run migrations, create the owner and seed again. Keep the existing database and its application key intact.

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
  WP -->|Join, sign in or chat| UI[React interface]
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
- The portal supplies website prices. The sample timetable remains editorial content. The separate enquiry form opens the visitor’s mail application. Live chat uses the portal inbox.
- The included tests do not establish live payment settlement, email delivery, SMS delivery or physical camera compatibility.

See [third-party credits](docs/credits.md) for the website design, fonts, imagery and dependency notices.
