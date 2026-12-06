<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title','Beranda') · TemuLapak</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="stylesheet" href="/market.css">
    <link rel="stylesheet" href="/prototype.css?v=4">
    <link rel="stylesheet" href="/nav-menu.css?v=3">
    <link rel="stylesheet" href="/custom-select.css?v=2">
    <link rel="stylesheet" href="/custom-date.css?v=1">
    <link rel="stylesheet" href="/confirm-dialog.css?v=1">
    <link rel="stylesheet" href="/toasts.css">
    <script defer src="/money-input.js"></script>
    <script defer src="/nav-menu.js?v=2"></script>
    <script defer src="/custom-select.js?v=1"></script>
    <script defer src="/custom-date.js?v=2"></script>
    <script defer src="/confirm-dialog.js?v=1"></script>
    @stack('styles')
</head>
<body>
@include('market.header')
@include('market.toasts')
<main>@yield('content')</main>
@include('market.footer')
</body>
</html>
