@php($brand = \App\Brand::current())
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><meta name="referrer" content="no-referrer">
<title>{{ $brand['name'] }} · {{ $brand['portal_label'] }}</title>
@if($brand['favicon'])<link rel="icon" href="{{ $brand['favicon'] }}">@endif
<meta name="theme-color" content="{{ $brand['sidebar'] }}">
@guest
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.gymGuest=true;</script>
@endguest
<script>window.gymBrand={{ Illuminate\Support\Js::from($brand) }};</script>
@viteReactRefresh
@vite('resources/js/main.jsx')
</head><body><div id="root"></div></body></html>
