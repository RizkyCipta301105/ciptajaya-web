<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Panel') - {{ \App\Models\Setting::getValue('site_name', 'Cipta Jaya Printing') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-stone-900 antialiased">
    <div class="flex min-h-screen">
        {{-- Desktop Sidebar --}}
        <aside class="hidden w-64 shrink-0 flex-col bg-ink text-white lg:flex">
            <div class="flex items-center gap-2.5 border-b border-white/15 px-5 py-4">
                <x-logo-mark tone="light" class="h-10 w-10 shrink-0" />
                <div>
                    <p class="text-lg font-black leading-none text-white [font-stretch:120%]">{{ \App\Models\Setting::getValue('site_name', 'Cipta Jaya Printing') }}</p>
                    <p class="mt-1 text-xs text-stone-300">Panel admin toko</p>
                </div>
            </div>

            <nav aria-label="Menu navigasi admin" class="flex-1 overflow-y-auto px-3 py-4">
                @include('admin.partials.sidebar-links')
            </nav>

            <div class="border-t border-white/15 p-4 text-xs text-stone-200">
                <p class="truncate font-semibold text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-stone-300">{{ auth()->user()->email }}</p>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-stone-200 bg-white">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button
                            id="admin-drawer-open"
                            type="button"
                            aria-label="Menu"
                            aria-expanded="false"
                            aria-controls="admin-drawer"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-stone-400 text-stone-700 hover:bg-stone-100 lg:hidden cursor-pointer"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <h1 class="text-base font-extrabold text-stone-900 sm:text-lg">@yield('header', 'Dashboard')</h1>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <span class="hidden text-xs font-semibold text-stone-600 md:inline">{{ auth()->user()->name }}</span>
                        <a href="{{ route('home') }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                            Lihat Website
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-stone-400 px-3 text-xs font-bold text-stone-700 hover:bg-stone-100 cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if (session('success'))
                    <div role="status" class="mb-4 rounded-xl border border-stone-400 bg-white px-4 py-3 text-sm font-semibold text-ink">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-4 rounded-xl border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep">
                        {{ session('error') }}
                    </div>
                @endif

                {{-- Halaman yang menampilkan error di samping kolomnya mengisi section inline_errors supaya pesan tidak muncul dua kali. --}}
                @if ($errors->any() && ! View::hasSection('inline_errors'))
                    <div role="alert" class="mb-4 rounded-xl border border-magenta bg-magenta-tint p-4 text-xs text-magenta-deep">
                        <p class="font-bold">Terjadi kesalahan validasi:</p>
                        <ul class="mt-1 list-disc pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Navigation Drawer (<dialog> following navigation-drawer pattern) --}}
    <dialog class="Drawer" id="admin-drawer" aria-label="Menu navigasi admin">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet bg-ink text-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-white/15 px-4 py-3.5">
                    <span class="text-sm font-extrabold">Admin Panel</span>
                    <button
                        id="admin-drawer-close"
                        type="button"
                        aria-label="Tutup menu"
                        autofocus
                        class="inline-flex h-11 items-center rounded-lg bg-white/15 px-3 text-xs font-bold text-white hover:bg-white/25 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div class="p-3">
                    @include('admin.partials.sidebar-links')
                </div>
            </nav>
        </div>
    </dialog>
</body>
</html>
