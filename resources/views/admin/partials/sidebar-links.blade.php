@php
    $navItems = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard'],
        ['route' => 'admin.queue.index', 'active' => 'admin.queue.*', 'label' => 'Antrean'],
        ['route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'label' => 'Pesanan'],
        ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'label' => 'Laporan'],
        ['route' => 'admin.expenses.index', 'active' => 'admin.expenses.*', 'label' => 'Pengeluaran'],
        ['route' => 'admin.products.index', 'active' => 'admin.products.*', 'label' => 'Produk'],
        ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'Kategori'],
        ['route' => 'admin.banners.index', 'active' => 'admin.banners.*', 'label' => 'Banner'],
        ['route' => 'admin.settings.edit', 'active' => 'admin.settings.*', 'label' => 'Pengaturan Toko'],
        ['route' => 'admin.branches.index', 'active' => 'admin.branches.*', 'label' => 'Cabang'],
    ];
@endphp

<ul class="space-y-1">
    @foreach ($navItems as $item)
        @php $isCurrent = request()->routeIs($item['active']); @endphp
        <li>
            <a
                href="{{ route($item['route']) }}"
                @if ($isCurrent) aria-current="page" @endif
                class="flex items-center justify-between min-h-11 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ $isCurrent ? 'bg-magenta text-white' : 'text-stone-200 hover:bg-white/10 hover:text-white' }}"
            >
                <span>{{ $item['label'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
