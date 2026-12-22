<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Panel') - {{ $adminSiteName }}</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <a href="#konten-admin" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lompat ke konten
    </a>

    <div class="cmyk-bar" aria-hidden="true"></div>

    <div class="flex min-h-[calc(100vh-4px)]">
        {{-- Desktop Sidebar --}}
        <aside class="hidden w-64 shrink-0 flex-col bg-ink text-white lg:flex">
            <div class="flex items-center gap-3 border-b border-white/15 px-5 py-4">
                <x-logo-mark tone="light" class="h-9 w-9 shrink-0" />
                <div class="min-w-0">
                    <p class="truncate text-base font-black leading-tight text-white [font-stretch:120%]">{{ $adminSiteName }}</p>
                    <p class="mt-0.5 text-xs text-stone-300">Meja admin</p>
                </div>
            </div>

            <nav aria-label="Menu navigasi admin" class="flex-1 overflow-y-auto px-3 py-4">
                @include('admin.partials.sidebar-links')
            </nav>

            <div class="border-t border-white/15 px-5 py-4 text-xs">
                <p class="truncate font-bold text-white">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 truncate text-stone-300">{{ auth()->user()->email }}</p>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-stone-300 bg-paper">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            id="admin-drawer-open"
                            type="button"
                            aria-expanded="false"
                            aria-controls="admin-drawer"
                            class="inline-flex h-11 shrink-0 items-center gap-2 rounded-lg border border-stone-400 bg-white px-3 text-xs font-bold text-ink hover:border-ink hover:bg-stone-100 lg:hidden cursor-pointer"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Menu</span>
                        </button>
                        <h1 class="truncate text-lg font-black text-ink sm:text-xl">@yield('header', 'Ringkasan Toko')</h1>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <search class="hidden md:block">
                            <form method="GET" action="{{ route('admin.orders.index') }}">
                                <label for="admin-quick-search" class="sr-only">Cari pesanan</label>
                                <div class="relative">
                                    <input
                                        id="admin-quick-search"
                                        type="search"
                                        name="q"
                                        value="{{ request()->routeIs('admin.orders.*') ? request('q') : '' }}"
                                        enterkeyhint="search"
                                        placeholder="Cari pesanan, nama, HP..."
                                        class="h-11 w-56 rounded-lg border border-stone-400 bg-white pl-9 pr-3 text-xs text-ink placeholder:text-stone-500 focus:border-ink xl:w-64"
                                    >
                                    <svg class="pointer-events-none absolute left-3 top-3.5 h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                                    </svg>
                                </div>
                            </form>
                        </search>

                        <a href="{{ route('home') }}" class="hidden h-11 items-center rounded-lg border border-ink bg-white px-3.5 text-xs font-bold text-ink hover:bg-ink hover:text-white sm:inline-flex">
                            Lihat toko
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-stone-400 bg-white px-3.5 text-xs font-bold text-stone-700 hover:border-ink hover:text-ink cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="konten-admin" tabindex="-1" class="flex-1 p-4 sm:p-6">
                <div class="mx-auto w-full max-w-7xl">
                    @if (session('success'))
                        <div role="status" class="mb-5 rounded-lg border border-ink bg-white px-4 py-3 text-sm font-semibold text-ink">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="mb-5 rounded-lg border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{-- Halaman yang menampilkan error di samping kolomnya mengisi section inline_errors supaya pesan tidak muncul dua kali. --}}
                    @if ($errors->any() && ! View::hasSection('inline_errors'))
                        <div role="alert" class="mb-5 rounded-lg border border-magenta bg-magenta-tint p-4 text-xs text-magenta-deep">
                            <p class="font-bold">Periksa kembali isian berikut:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    {{-- Mobile Navigation Drawer (<dialog> following navigation-drawer pattern) --}}
    <dialog class="Drawer" id="admin-drawer" aria-label="Menu navigasi admin">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet bg-ink text-white shadow-2xl">
                <div>
                    <div class="cmyk-bar" aria-hidden="true"></div>
                    <div class="flex items-center justify-between gap-2 border-b border-white/15 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-logo-mark tone="light" class="h-8 w-8 shrink-0" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-black leading-tight text-white [font-stretch:120%]">{{ $adminSiteName }}</p>
                                <p class="text-xs text-stone-300">Meja admin</p>
                            </div>
                        </div>
                        <button
                            id="admin-drawer-close"
                            type="button"
                            aria-label="Tutup menu"
                            autofocus
                            class="inline-flex h-11 shrink-0 items-center rounded-lg bg-white/15 px-3 text-xs font-bold text-white hover:bg-white/25 cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>

                <div class="flex flex-1 flex-col overflow-y-auto px-3 py-4">
                    <search class="mb-4">
                        <form method="GET" action="{{ route('admin.orders.index') }}">
                            <label for="admin-drawer-search" class="sr-only">Cari pesanan</label>
                            <input
                                id="admin-drawer-search"
                                type="search"
                                name="q"
                                value="{{ request()->routeIs('admin.orders.*') ? request('q') : '' }}"
                                enterkeyhint="search"
                                placeholder="Cari pesanan, nama, HP..."
                                class="h-11 w-full rounded-lg border border-white/25 bg-white/10 px-3 text-xs text-white placeholder:text-stone-300 focus:border-white"
                            >
                        </form>
                    </search>

                    @include('admin.partials.sidebar-links')

                    <div class="mt-auto border-t border-white/15 pt-4">
                        <a href="{{ route('home') }}" class="mb-3 flex h-11 items-center justify-center rounded-lg border border-white/30 px-3 text-xs font-bold text-white hover:bg-white/10 sm:hidden">
                            Lihat toko
                        </a>
                        <div class="px-2 text-xs">
                            <p class="truncate font-bold text-white">{{ auth()->user()->name }}</p>
                            <p class="mt-0.5 truncate text-stone-300">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
    </dialog>

    {{-- Reusable Native Confirmation Dialog --}}
    <dialog
        id="admin-confirm-dialog"
        closedby="any"
        aria-labelledby="admin-confirm-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-stone-300 bg-white p-0 text-ink shadow-xl"
    >
        <div class="border-b-2 border-ink px-5 py-4">
            <h2 id="admin-confirm-dialog-title" data-confirm-dialog-title class="text-base font-black text-ink">Konfirmasi tindakan</h2>
        </div>
        <div class="px-5 py-4">
            <p data-confirm-dialog-message class="text-sm leading-relaxed text-stone-700"></p>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-confirm-dialog-cancel
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-stone-400 bg-white px-4 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    data-confirm-dialog-accept
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer"
                >
                    Ya, lanjutkan
                </button>
            </div>
        </div>
    </dialog>
</body>
</html>
