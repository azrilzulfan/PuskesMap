@props([
    'title' => 'PuskesMap - Sistem Pendukung Keputusan Spasial Kota Bogor',
    'bodyBg' => 'bg-[var(--base)]',
    'bodyClass' => '',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sm.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-sm.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body data-alpine="bundled" class="sdss-shell min-h-dvh {{ $bodyBg }} text-[var(--text)] antialiased overflow-x-clip {{ $bodyClass }}">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:inline-flex focus:min-h-11 focus:items-center focus:rounded-full focus:bg-[var(--accent)] focus:px-5 focus:py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow)] focus:outline-2 focus:outline-offset-2 focus:outline-[var(--accent)]">
        Lewati ke konten utama
    </a>
    {{ $slot }}
</body>
</html>
