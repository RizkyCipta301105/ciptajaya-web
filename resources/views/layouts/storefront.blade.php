@php
    $siteName = $siteSettings['site_name'] ?? 'Cipta Jaya Printing';
    $mainBranch = $branches->firstWhere('is_main', true) ?? $branches->first();
    $waNumber = $mainBranch ? preg_replace('/\D+/', '', (string) $mainBranch->whatsapp) : null;
    $waUrl = $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo '.$siteName.', saya mau tanya.') : null;
    $hours = $siteSettings['operational_hours'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $siteName.' - '.($siteSettings['tagline'] ?? 'Print dan fotokopi'))</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper pb-16 font-sans text-ink antialiased lg:pb-0">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lompat ke konten
    </a>

    <div class="cmyk-bar" aria-hidden="true"></div>

    {{-- Baris info toko (desktop) --}}
    <div class="hidden border-b border-stone-300/70 text-xs text-stone-700 lg:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-2">
            <p class="truncate">
                @if (! empty($siteSettings['announcement']))
                    <span class="font-semibold text-ink">{{ $siteSettings['announcement'] }}</span>
                    <span class="mx-2 text-stone-400" aria-hidden="true">/</span>
                @endif
                @if ($hours)
                    <span>Jam buka: {{ $hours }}</span>
                @endif
            </p>

            <div class="flex shrink-0 items-center gap-4">
                @if ($mainBranch?->google_maps_url)
                    <a href="{{ $mainBranch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-ink underline-offset-2 hover:underline">
                        Petunjuk arah
                    </a>
                @endif
                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-ink underline-offset-2 hover:underline">
                        WhatsApp {{ $mainBranch->phone }}
                    </a>
                @endif

                @auth
                    <span class="h-3 w-px bg-stone-300" aria-hidden="true"></span>
                    <span class="font-medium text-stone-800">{{ auth()->user()->name }}</span>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="font-semibold text-magenta hover:underline">Admin Panel</a>
                    @else
                        <a href="{{ route('orders.index') }}" class="font-semibold text-ink hover:underline">Transaksi</a>
                        <a href="{{ route('profile.edit') }}" class="font-medium text-stone-700 hover:underline">Profil</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="font-medium text-stone-700 hover:text-magenta">Keluar</button>
                    </form>
                @endauth
            </div>
        </div>
    </div>

    {{-- Header utama --}}
    <header class="sticky top-0 z-40 border-b border-stone-300/70 bg-paper">
        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 lg:gap-6">
            <a href="{{ route('home') }}" class="flex min-h-11 shrink-0 items-center gap-2" aria-label="{{ $siteName }}, ke beranda">
                @if (! empty($siteSettings['site_logo']))
                    <img src="{{ $siteSettings['site_logo'] }}" alt="" width="36" height="36" class="h-9 w-auto object-contain">
                @else
                    <x-logo-mark class="h-10 w-10 shrink-0" />
                @endif
                <span class="leading-none">
                    <span class="block max-w-[8.5rem] text-base font-black leading-tight tracking-tight text-ink [font-stretch:120%] sm:max-w-none sm:text-xl">{{ $siteName }}</span>
                    @if (! empty($siteSettings['tagline']))
                        <span class="mt-0.5 hidden text-xs font-medium text-stone-600 xl:block">{{ $siteSettings['tagline'] }}</span>
                    @endif
                </span>
            </a>

            <div class="relative hidden lg:block" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="desktop-category-menu"
                    class="inline-flex items-center gap-2 rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-sm font-semibold text-ink transition hover:border-ink"
                >
                    Kategori
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div
                    id="desktop-category-menu"
                    x-show="open"
                    x-transition.opacity
                    style="display: none;"
                    class="absolute left-0 z-50 mt-2 w-80 rounded-xl border border-stone-300 bg-white p-2 shadow-lg"
                >
                    @foreach ($navCategories as $navCategory)
                        <a href="{{ route('categories.show', $navCategory) }}" class="flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-stone-100">
                            <x-category-icon :icon="$navCategory->icon" class="mt-0.5 h-4 w-4 text-stone-600" />
                            <span>
                                <span class="block text-sm font-semibold text-ink">{{ $navCategory->name }}</span>
                                @if ($navCategory->subcategories->isNotEmpty())
                                    <span class="mt-0.5 block text-xs text-stone-600">{{ $navCategory->subcategories->pluck('name')->join(', ') }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                    <a href="{{ route('catalog.index') }}" class="mt-1 block rounded-lg border-t border-stone-200 px-3 py-2.5 text-sm font-semibold text-ink hover:bg-stone-100">
                        Lihat semua produk
                    </a>
                </div>
            </div>

            <search class="min-w-0 flex-1">
                <form method="GET" action="{{ route('catalog.index') }}">
                    <label for="header-search" class="sr-only">Cari layanan atau produk</label>
                    <div class="relative">
                        <input
                            id="header-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            enterkeyhint="search"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            placeholder="Cari layanan..."
                            class="h-11 w-full rounded-lg border border-stone-400 bg-white pl-9 pr-3 text-sm text-ink placeholder:text-stone-500 focus:border-ink"
                        >
                        <svg class="pointer-events-none absolute left-3 top-3.5 h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                        </svg>
                    </div>
                </form>
            </search>

            <div class="flex shrink-0 items-center gap-2">
                <a
                    href="{{ route('cart.index') }}"
                    aria-label="Keranjang ({{ $cartCount ?? 0 }} item)"
                    class="relative inline-flex h-11 items-center gap-2 rounded-lg border border-stone-300 bg-white px-3 text-sm font-semibold text-ink transition hover:border-ink"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9m12-9l2 9m-9 0h6" />
                    </svg>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span data-cart-badge class="tabular inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-magenta px-1.5 text-xs font-bold text-white">
                        {{ $cartCount ?? 0 }}
                    </span>
                </a>

                @guest
                    <a href="{{ route('login') }}" class="hidden h-11 items-center rounded-lg px-3.5 text-sm font-semibold text-ink hover:bg-stone-200/60 lg:inline-flex">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="hidden h-11 items-center rounded-lg bg-ink px-4 text-sm font-semibold text-white hover:bg-ink-deep lg:inline-flex">
                        Daftar akun
                    </a>
                @endguest
            </div>
        </div>
    </header>

    <main id="konten" tabindex="-1">
        @if (session('success'))
            <div class="mx-auto mt-4 max-w-7xl px-4">
                <div role="status" class="rounded-lg border border-ink bg-white px-4 py-3 text-sm font-semibold text-ink">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mx-auto mt-4 max-w-7xl px-4">
                <div role="alert" class="rounded-lg border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-16 bg-ink text-stone-300">
        <div class="cmyk-bar" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-[1.4fr_1fr_1fr]">
            <section aria-labelledby="footer-toko">
                <h2 id="footer-toko" class="flex items-center gap-3 text-2xl font-black text-white [font-stretch:120%]">
                    <x-logo-mark tone="light" class="h-10 w-10 shrink-0" />
                    <span>{{ $siteName }}</span>
                </h2>
                <p class="mt-3 max-w-md text-sm leading-relaxed">
                    {{ $siteSettings['footer_about'] ?? '' }}
                </p>

                <dl class="mt-5 space-y-3 text-sm">
                    @if (! empty($siteSettings['store_address']))
                        <div>
                            <dt class="text-xs text-stone-400">Alamat</dt>
                            <dd class="text-white">{{ $siteSettings['store_address'] }}</dd>
                        </div>
                    @endif
                    @if ($hours)
                        <div>
                            <dt class="text-xs text-stone-400">Jam buka</dt>
                            <dd class="text-white">{{ $hours }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center rounded-lg bg-white px-4 text-sm font-semibold text-ink hover:bg-stone-200">
                            Chat WhatsApp
                        </a>
                    @endif
                    @if ($mainBranch?->google_maps_url)
                        <a href="{{ $mainBranch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center rounded-lg border border-stone-500 px-4 text-sm font-semibold text-white hover:border-white">
                            Buka di Google Maps
                        </a>
                    @endif
                </div>

                @if ($branches->count() > 1)
                    <ul class="mt-6 space-y-3 border-t border-stone-700 pt-5 text-sm">
                        @foreach ($branches as $branch)
                            <li>
                                <p class="font-semibold text-white">{{ $branch->name }}</p>
                                <p class="text-stone-300">{{ $branch->address }}</p>
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $branch->whatsapp) }}" target="_blank" rel="noopener noreferrer" class="text-white underline underline-offset-2">WhatsApp {{ $branch->phone }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <nav aria-labelledby="footer-kategori">
                <h2 id="footer-kategori" class="text-sm font-bold text-white">Layanan</h2>
                <ul class="mt-1 text-sm">
                    @foreach ($navCategories as $navCategory)
                        <li>
                            <a href="{{ route('categories.show', $navCategory) }}" class="inline-flex min-h-11 items-center hover:text-white hover:underline">{{ $navCategory->name }}</a>
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center hover:text-white hover:underline">Semua produk</a>
                    </li>
                </ul>
            </nav>

            <section aria-labelledby="footer-bayar">
                <h2 id="footer-bayar" class="text-sm font-bold text-white">Bayar dan ambil</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach (array_filter(array_map('trim', explode(',', (string) ($siteSettings['payment_methods'] ?? '')))) as $method)
                        <li>{{ $method }}</li>
                    @endforeach
                </ul>
                <ul class="mt-4 space-y-2 border-t border-stone-700 pt-4 text-sm">
                    @foreach (array_filter(array_map('trim', explode(',', (string) ($siteSettings['shipping_couriers'] ?? '')))) as $courier)
                        <li>{{ $courier }}</li>
                    @endforeach
                </ul>

                @php
                    $socials = array_filter([
                        'Instagram' => $siteSettings['instagram_url'] ?? null,
                        'Facebook' => $siteSettings['facebook_url'] ?? null,
                        'TikTok' => $siteSettings['tiktok_url'] ?? null,
                    ]);
                @endphp
                @if ($socials)
                    <ul class="mt-4 flex flex-wrap gap-3 border-t border-stone-700 pt-4 text-sm">
                        @foreach ($socials as $label => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-white hover:underline">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <div class="border-t border-stone-700">
            <p class="mx-auto max-w-7xl px-4 py-2 text-xs text-stone-400">
                &copy; {{ date('Y') }} {{ $siteName }}. Foto ilustrasi produk dari
                <a href="https://unsplash.com/license" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center underline underline-offset-2 hover:text-white">Unsplash<span class="sr-only"> (buka di tab baru)</span></a>, bukan foto toko.
            </p>
        </div>
    </footer>

    {{-- Navigasi bawah (mobile) --}}
    <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-40 grid h-16 grid-cols-5 border-t border-stone-300 bg-white lg:hidden">
        @php
            $tabBase = 'flex flex-col items-center justify-center gap-0.5 text-xs font-medium';
        @endphp
        <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="{{ $tabBase }} {{ request()->routeIs('home') ? 'font-bold text-magenta' : 'text-stone-700' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l9-8 9 8M5 10v10h14V10" />
            </svg>
            <span>Beranda</span>
        </a>

        <button type="button" onclick="document.getElementById('mobile-category-dialog').showModal()" class="{{ $tabBase }} {{ request()->routeIs('categories.show', 'catalog.index') ? 'font-bold text-magenta' : 'text-stone-700' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h7v7H4V6zm9 0h7v7h-7V6zM4 15h7v3H4v-3zm9 0h7v3h-7v-3z" />
            </svg>
            <span>Kategori</span>
        </button>

        <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif class="{{ $tabBase }} {{ request()->routeIs('orders.*') ? 'font-bold text-magenta' : 'text-stone-700' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5h6m-6 4h6m-6 4h4M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z" />
            </svg>
            <span>Transaksi</span>
        </a>

        @if ($branches->count() > 1)
            <button type="button" onclick="document.getElementById('mobile-chat-dialog').showModal()" class="{{ $tabBase }} text-stone-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8m-8 4h5m-9 6l1.5-4.5A8.5 8.5 0 1120.5 12a8.5 8.5 0 01-12.5 7.4L4 20z" />
                </svg>
                <span>WhatsApp</span>
            </button>
        @elseif ($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="{{ $tabBase }} text-stone-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8m-8 4h5m-9 6l1.5-4.5A8.5 8.5 0 1120.5 12a8.5 8.5 0 01-12.5 7.4L4 20z" />
                </svg>
                <span>WhatsApp</span>
            </a>
        @else
            <span class="{{ $tabBase }} text-stone-400" aria-hidden="true"></span>
        @endif

        <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('profile.edit')) : route('login') }}" class="{{ $tabBase }} {{ request()->routeIs('profile.*', 'login') ? 'font-bold text-magenta' : 'text-stone-700' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0" />
            </svg>
            <span>{{ auth()->check() ? 'Akun' : 'Masuk' }}</span>
        </a>
    </nav>

    <dialog
        id="mobile-category-dialog"
        closedby="any"
        aria-labelledby="mobile-category-title"
        class="m-0 mt-auto max-h-[82vh] w-full max-w-none rounded-t-2xl bg-paper p-0 text-ink"
    >
        <div class="p-5">
            <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                <h2 id="mobile-category-title" class="text-base font-bold">Pilih layanan</h2>
                <form method="dialog">
                    <button type="submit" class="h-10 rounded-lg bg-white px-4 text-sm font-semibold text-ink ring-1 ring-stone-300 hover:ring-ink">
                        Tutup
                    </button>
                </form>
            </div>

            <ul class="mt-4 divide-y divide-stone-300 rounded-xl bg-white ring-1 ring-stone-300">
                @foreach ($navCategories as $navCategory)
                    <li>
                        <a href="{{ route('categories.show', $navCategory) }}" class="flex items-center gap-3 px-4 py-3.5">
                            <x-category-icon :icon="$navCategory->icon" class="h-5 w-5 text-stone-600" />
                            <span class="text-sm font-semibold">{{ $navCategory->name }}</span>
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('catalog.index') }}" class="block px-4 py-3.5 text-sm font-semibold text-magenta">Lihat semua produk</a>
                </li>
            </ul>
        </div>
    </dialog>

    @if ($branches->count() > 1)
        <dialog
            id="mobile-chat-dialog"
            closedby="any"
            aria-labelledby="mobile-chat-title"
            class="m-0 mt-auto max-h-[80vh] w-full max-w-none rounded-t-2xl bg-paper p-0 text-ink"
        >
            <div class="p-5">
                <div class="flex items-center justify-between border-b border-stone-300 pb-3">
                    <h2 id="mobile-chat-title" class="text-base font-bold">Chat toko lewat WhatsApp</h2>
                    <form method="dialog">
                        <button type="submit" class="h-10 rounded-lg bg-white px-4 text-sm font-semibold text-ink ring-1 ring-stone-300 hover:ring-ink">Tutup</button>
                    </form>
                </div>
                <ul class="mt-4 divide-y divide-stone-300 rounded-xl bg-white ring-1 ring-stone-300">
                    @foreach ($branches as $branch)
                        <li>
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $branch->whatsapp) }}" target="_blank" rel="noopener noreferrer" class="block px-4 py-3.5">
                                <span class="block text-sm font-bold">{{ $branch->name }}</span>
                                <span class="block text-xs text-stone-600">{{ $branch->operational_hours }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </dialog>
    @endif

    @stack('scripts')
</body>
</html>
