@php($brand = \App\Brand::current())
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><meta name="referrer" content="no-referrer">
<title>{{ $brand['name'] }} · {{ $brand['portal_label'] }}</title>
<link rel="icon" href="{{ $brand['favicon'] ?: asset('auracle-icon.png') }}">
<link rel="apple-touch-icon" href="{{ $brand['favicon'] ?: asset('auracle-icon.png') }}">
<meta name="theme-color" content="{{ $brand['sidebar'] }}">
@guest
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.gymGuest=true;</script>
@endguest
<script>window.gymTestCheckout={{ str_starts_with((string)config('billing.flutterwave.key'),'FLWSECK_TEST-') ? 'true' : 'false' }};window.gymBrand={{ Illuminate\Support\Js::from($brand) }};</script>
@viteReactRefresh
@vite('resources/js/main.jsx')
</head><body><div id="root"></div></body></html>
