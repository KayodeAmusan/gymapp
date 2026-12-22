<!doctype html><html lang="en"><body style="font-family:Arial,sans-serif;color:#171916">
<div style="max-width:560px;margin:auto;padding:24px;border-top:6px solid {{ $brand['accent'] }}">
<h2>{{ $brand['name'] }}</h2>
<p>Use the link below to set your member or staff password.</p>
<p><a href="{{ $url }}">Set password</a></p>
<p>This link expires in {{ config('auth.passwords.users.expire') }} minutes. If you did not request it, ignore this email.</p>
<p>{{ $brand['support_email'] }}</p></div></body></html>
