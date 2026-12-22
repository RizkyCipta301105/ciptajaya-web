@php
    $queueCount = (int) ($adminNavCounts['queue'] ?? 0);
    $overdueCount = (int) ($adminNavCounts['overdue'] ?? 0);
    $uncheckedFilesCount = (int) ($adminNavCounts['unchecked_files'] ?? 0);

    $navGroups = [
        [
            'label' => 'Operasional',
            'items' => [
                [
                    'route' => 'admin.dashboard',
                    'active' => 'admin.dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.queue.index',
                    'active' => 'admin.queue.*',
                    'label' => 'Antrean',
                    'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'badge' => $queueCount > 0 ? [
                        'count' => $queueCount,
                        'urgent' => $overdueCount > 0,
                        'sr' => $overdueCount > 0 ? "pesanan di antrean ({$overdueCount} lewat estimasi)" : 'pesanan di antrean',
                    ] : null,
                ],
                [
                    'route' => 'admin.orders.index',
                    'active' => 'admin.orders.*',
                    'label' => 'Pesanan',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                    'badge' => $uncheckedFilesCount > 0 ? [
                        'count' => $uncheckedFilesCount,
                        'urgent' => true,
                        'sr' => 'pesanan dengan file belum dicek',
                    ] : null,
                ],
            ],
        ],
        [
            'label' => 'Keuangan',
            'items' => [
                [
                    'route' => 'admin.reports.index',
                    'active' => 'admin.reports.*',
                    'label' => 'Laporan',
                    'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.expenses.index',
                    'active' => 'admin.expenses.*',
                    'label' => 'Pengeluaran',
                    'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
                    'badge' => null,
                ],
            ],
        ],
        [
            'label' => 'Katalog & Toko',
            'items' => [
                [
                    'route' => 'admin.products.index',
                    'active' => 'admin.products.*',
                    'label' => 'Produk',
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.categories.index',
                    'active' => 'admin.categories.*',
                    'label' => 'Kategori',
                    'icon' => 'M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.banners.index',
                    'active' => 'admin.banners.*',
                    'label' => 'Banner',
                    'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.settings.edit',
                    'active' => 'admin.settings.*',
                    'label' => 'Pengaturan Toko',
                    'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
                    'badge' => null,
                ],
                [
                    'route' => 'admin.branches.index',
                    'active' => 'admin.branches.*',
                    'label' => 'Cabang',
                    'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z',
                    'badge' => null,
                ],
            ],
        ],
    ];
@endphp

<div class="space-y-5">
    @foreach ($navGroups as $group)
        <div>
            <p class="mb-1.5 px-3 text-xs font-semibold text-stone-400">{{ $group['label'] }}</p>
            <ul class="space-y-1">
                @foreach ($group['items'] as $item)
                    @php $isCurrent = request()->routeIs($item['active']); @endphp
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($isCurrent) aria-current="page" @endif
                            class="flex min-h-11 items-center justify-between gap-2 rounded-r-lg border-l-4 py-2.5 pl-2.5 pr-3 text-sm transition {{ $isCurrent ? 'border-magenta bg-white/10 font-bold text-white' : 'border-transparent font-medium text-stone-200 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="flex min-w-0 items-center gap-2.5">
                                <svg class="h-[18px] w-[18px] shrink-0 {{ $isCurrent ? 'text-white' : 'text-stone-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['icon'] }}" />
                                </svg>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>

                            @if ($item['badge'])
                                <span class="tabular inline-flex min-w-6 shrink-0 items-center justify-center rounded-md px-1.5 py-0.5 text-xs font-bold {{ $item['badge']['urgent'] ? 'bg-magenta text-white' : 'bg-white/15 text-stone-100' }}">
                                    {{ $item['badge']['count'] }}
                                    <span class="sr-only"> {{ $item['badge']['sr'] }}</span>
                                </span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
