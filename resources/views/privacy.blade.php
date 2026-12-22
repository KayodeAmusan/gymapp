@php($brand = \App\Brand::current())
@php($contact = $brand['support_email'] ?: config('mail.from.address'))
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><link rel="icon" href="{{ $brand['favicon'] ?: asset('auracle-icon.png') }}">
<link rel="apple-touch-icon" href="{{ $brand['favicon'] ?: asset('auracle-icon.png') }}">
<title>Privacy and help · {{ $brand['name'] }}</title>
<style>body{margin:0 auto;max-width:720px;padding:36px 22px 80px;font:17px/1.65 system-ui;color:#212523}h1,h2{line-height:1.18}h2{margin-top:36px;font-size:23px}a{color:#a22d0d}.notice{background:#fff1e9;padding:16px;border-left:4px solid #e04b24}small{font-size:14px}</style></head>
<body><main>
<a href="/">← {{ $brand['name'] }}</a><h1>Privacy and help</h1>
<p class="notice"><strong>Adult demonstration only, ages 18 and over.</strong> Use fictional information and test payment details. Do not enter real card numbers, health information, biometric data or children's details. This preview does not sell real memberships.</p>
<p>The gym determines membership and admission rules. Its contracted platform manager supports the service. For this preview contact <a href="mailto:{{ $contact }}">{{ $contact }}</a> about personal data, membership prices, access decisions, cancellations, refunds or complaints. The registered operator and its final service providers must be confirmed before public enrolment.</p>
<h2>What the service handles</h2>
<ul><li>Names, email addresses, phone numbers and login details support accounts, staff access and recovery. Optional profile information can include an emergency contact, photo, date of birth and gender. Leave these fields empty for the preview.</li>
<li>Membership numbers, orders, payment references, receipts, visits and check-in decisions help manage plans, account history and disputes. Staff can check you in manually. A QR scan reads a temporary code on the reception device. The gym does not use facial recognition.</li>
<li>Session cookies keep you signed in and protect forms. Security and audit records help investigate unusual activity. Live chat stores messages and any optional visitor email with the gym. Reception handles chats and may use that email to follow up. Visitors can read replies during their current browser session. Members can send feedback and complaints directly to administrators. Staff actions are recorded for accountability. Use fictional information only. The separate website enquiry form opens your email app. Your message is sent only if you send the email.</li></ul>
<h2>Choices and access</h2>
<p>Account operation and security are separate from optional membership alerts. You can turn email and SMS updates on or off in Profile. We record the choice and time. Essential security messages such as sign-in codes are separate. We do not use these choices for advertising.</p>
<p>Authorised staff and the hosting provider support the service. If you start hosted checkout, the selected payment provider receives the order reference, amount, currency and email. Configured mail services and BulkSMS Nigeria handle messages when enabled. Hosting locations and cross-border safeguards must be confirmed before real data is accepted.</p>
<h2>Records and your rights</h2>
<p>Preview records persist until the operator removes them. The operator must clear demonstration data before live use and define retention periods for backups, financial records and logs. Contact us to ask what we hold, request a copy, correction, transfer, restriction or deletion, object to processing, withdraw an optional choice or ask for a human review of a denied visit. Some records may need to be kept by law.</p>
<p>Write from your account email with the request type. Do not send passwords, one-time codes, card details or identity documents. We may need to verify your identity. You may also contact the <a href="https://ndpc.gov.ng/" rel="noreferrer">Nigeria Data Protection Commission</a> or the <a href="https://fccpc.gov.ng/" rel="noreferrer">Federal Competition and Consumer Protection Commission</a>.</p>
<small>Preview notice NG-preview-1 · Applies to the gym portal and companion website.</small>
</main></body></html>
