@props([
    'title' => 'Peta Interaktif Puskesmas Kota Bogor - PuskesMap',
    'bodyClass' => '',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0A6663">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>{{ $title }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sm.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-sm.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body data-alpine="bundled" class="sdss-shell h-dvh w-screen overflow-hidden bg-[var(--surface)] text-[var(--text)] antialiased {{ $bodyClass }}">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:inline-flex focus:min-h-11 focus:items-center focus:rounded-full focus:bg-[var(--accent)] focus:px-5 focus:py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow)] focus:outline-2 focus:outline-offset-2 focus:outline-[var(--accent)]">
        Lewati ke peta dan daftar puskesmas
    </a>
    {{ $slot }}
</body>
</html>
