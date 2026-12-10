@php
    $siteName = $siteSettings['site_name'] ?? 'Cipta Jaya Printing';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Akun - '.$siteName }}</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <div class="cmyk-bar" aria-hidden="true"></div>
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="text-center" aria-label="{{ $siteName }}, ke beranda">
            @if (! empty($siteSettings['site_logo']))
                <img src="{{ $siteSettings['site_logo'] }}" alt="" width="44" height="44" class="mx-auto mb-2 h-11 w-auto object-contain">
            @else
                <x-logo-mark class="mx-auto mb-2 h-14 w-14" />
            @endif
            <span class="block text-3xl font-black tracking-tight [font-stretch:120%]">{{ $siteName }}</span>
            @if (! empty($siteSettings['tagline']))
                <span class="mt-1 block text-sm text-stone-600">{{ $siteSettings['tagline'] }}</span>
            @endif
        </a>

        <div class="crop-marks m-2 mt-8 w-full max-w-md text-stone-400">
            <div class="rounded-sm bg-white p-6 ring-1 ring-stone-300 sm:p-8">
                {{ $slot }}
            </div>
        </div>

        <a href="{{ route('home') }}" class="mt-6 inline-flex h-11 items-center text-sm font-semibold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke beranda
        </a>
    </main>
</body>
</html>
