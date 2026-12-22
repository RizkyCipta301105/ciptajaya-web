{{-- Pengeluaran dan laba kotor untuk periode yang sama dengan omzet. --}}
@php
    $formatSigned = fn (int $amount): string => ($amount < 0 ? '-' : '').$rupiah(abs($amount));
@endphp
<section aria-labelledby="profit-heading" class="mt-6 rounded-lg border border-stone-300 bg-white p-5">
    <div class="flex flex-col gap-2 border-b-2 border-ink pb-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 id="profit-heading" class="text-base font-black text-ink">Pengeluaran dan laba kotor</h2>
            <p class="mt-1 text-xs text-stone-600">Laba kotor = omzet pesanan lunas dikurangi pengeluaran yang dicatat pada periode yang sama.</p>
        </div>
        <a href="{{ route('admin.expenses.index') }}" class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
            {{ $expenses['count'] > 0 ? 'Lihat pengeluaran' : 'Catat pengeluaran' }}
        </a>
    </div>

    <dl class="mt-4 grid gap-4 sm:grid-cols-3">
        <div>
            <dt class="text-xs font-bold text-stone-600">Omzet</dt>
            <dd class="tabular mt-1 text-2xl font-black text-ink">{{ $rupiah($summary['revenue']) }}</dd>
        </div>
        <div>
            <dt class="text-xs font-bold text-stone-600">Pengeluaran</dt>
            <dd class="tabular mt-1 text-2xl font-black text-ink">{{ $rupiah($expenses['total']) }}</dd>
        </div>
        <div>
            <dt class="text-xs font-bold text-stone-600">Laba kotor</dt>
            <dd class="tabular mt-1 text-2xl font-black {{ $grossProfit < 0 ? 'text-magenta-deep' : 'text-ink' }}">{{ $formatSigned($grossProfit) }}</dd>
        </div>
    </dl>

    @if ($expenses['count'] === 0)
        <p class="mt-4 border-t border-dashed border-stone-300 pt-3 text-sm text-stone-700">
            Belum ada pengeluaran yang dicatat untuk periode ini, jadi laba kotor masih sama dengan omzet dan belum memperhitungkan biaya.
        </p>
    @else
        @if ($grossProfit < 0)
            <p class="mt-4 text-sm font-semibold text-magenta-deep">Pengeluaran periode ini lebih besar dari omzet.</p>
        @endif
        <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-1 border-t border-dashed border-stone-300 pt-3 text-sm text-stone-700" aria-label="Pengeluaran per kategori">
            @foreach ($expenses['by_category'] as $row)
                <li>{{ $row['label'] }} <span class="tabular font-bold text-ink">{{ $rupiah($row['total']) }}</span></li>
            @endforeach
        </ul>
    @endif
</section>
