# Application reference

## Request flow

The React app runs on the portal origin and uses Laravel's web session. The sign-in page includes a guest CSRF token. Returning users load session state through `GET /api/session`. The client in [api.js](../resources/js/api.js) sends the CSRF header, refreshes the token from responses and returns to sign-in on an expired session. The dashboard is a separate JavaScript chunk. Camera decoding loads on demand.

Production staff sign-in requires a password followed by an emailed code. Account status, role and branch permissions are checked on the server. The API is designed for this first-party client. The public website reads public branding and prices and links visitors to the portal.

## Route map

Use [web.php](../routes/web.php) for exact methods, middleware and throttle settings. Run `php artisan route:list --path=api` to inspect a local installation. Paths below are relative to the portal origin.

| Purpose | Routes |
| --- | --- |
| Public pages | `/`, `/register`, `/reset/{token}`, `/privacy`, `/chat` |
| Conversations | `GET /api/support`, `POST /api/support`, `GET /api/support/{id}`, `POST /api/support/{id}/reply` |
| Signed-in queues | `GET /api/support/waiting` for the sidebar count and `POST /api/support/{id}/resolve` for the responsible staff role |
| Branch audit | `GET /api/audit` with optional `actor`, `action`, `date` and `page` filters for administrators |
| Account | `/api/session`, `/api/register`, `/api/login`, `/api/challenge`, `/api/forgot`, `/api/reset`, `/api/logout` |
| Profile and directory | `/api/profile`, `/api/photo/{id}`, `/api/overview`, `/api/members`, `/api/members/{id}`, `/api/staff`, `/api/staff/{id}` |
| Entitlements | `/api/plans`, `/api/plans/{id}`, `/api/members/{id}/subscriptions`, `/api/members/{id}/subscriptions/{subscription}` |
| Attendance | `/api/attendance`, `/api/attendance/pass`, `/api/attendance/search`, `/api/attendance/check-in` |
| Payments | `/api/billing/options`, `/api/subscriptions/{id}/checkout`, `/api/subscriptions/{id}/manual`, `/api/payments`, `/api/payments/{ref}/check`, `/api/payments/{ref}/receipt`, `/api/payments/{ref}/refunds` |
| Provider events | `/hooks/paystack`, `/hooks/flutterwave`, `/payment-return/{ref}` |
| Preferences | `/api/alerts`, `/api/branding`, `/brand-images/{id}` |

## Data model

```mermaid
erDiagram
  BRANCHES ||--o{ USERS : scopes
  BRANCHES ||--o{ PLANS : offers
  USERS ||--o| MEMBERS : identifies
  MEMBERS ||--o{ SUBSCRIPTIONS : holds
  PLANS ||--o{ SUBSCRIPTIONS : defines
  SUBSCRIPTIONS ||--o{ PAYMENTS : funds
  PAYMENTS ||--o| RECEIPTS : documents
  PAYMENTS ||--o{ REFUNDS : adjusts
  MEMBERS ||--o{ VISIT_PASSES : requests
  MEMBERS ||--o{ ATTENDANCE : records
  MEMBERS ||--o{ MEMBER_ALERTS : receives
  BRANCHES ||--o{ SUPPORT_THREADS : scopes
  USERS |o--o{ SUPPORT_THREADS : opens
  SUPPORT_THREADS ||--o{ SUPPORT_MESSAGES : contains
  USERS |o--o{ SUPPORT_MESSAGES : writes
  BRANCHES ||--o{ AUDIT_LOGS : scopes
  USERS |o--o{ AUDIT_LOGS : performs
```

- **Account and profile** — Staff and members share the users table. A member record carries the membership number and additional profile fields. Searchable names and protected contact fields have different storage requirements. Back up the application key with the recovery plan.
- **Subscription** — A plan describes what can be sold. A subscription tracks a specific member's term, visits and payment state. Granting a complimentary plan requires an administrator. Changes and renewals are checked against the previous term to avoid stale updates.
- **Settlement** — An online checkout creates a payment attempt. Server-side verification determines settlement. A browser redirect alone does not activate access. Receipts retain the branding in use at issuance. Refund records and access decisions are separate.
- **Admission** — Reception may use a short-lived pass or manual lookup. The portal checks eligibility and duplicate timing, records an attendance outcome and updates visit usage on admission. Review the [reception rules](attendance.md) before admitting a member.
- **Background jobs** — Scheduled commands handle reminders and alert delivery. Queued verification reconciles unresolved charges. See [deployment](deployment.md) for worker setup.
- **Audit and privacy** — Protect database exports, private uploads, logs and environment files. Use test identities in screenshots and issue reports. Keep audit records available for finance and access reviews.

See the [migrations](../database/migrations) for exact keys, columns and indexes. The diagram shows the principal business relationships only.
