<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title')</title>
<link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
<style>body { background: #fff; } .card { border: 0; box-shadow: none; } @media print { .np { display: none; } }</style></head>
<body onload="window.print()"><div class="container py-3">@yield('content')<div class="np text-center mt-3"><button class="btn btn-light" onclick="window.print()">{{ __('Print') }}</button></div></div></body></html>
