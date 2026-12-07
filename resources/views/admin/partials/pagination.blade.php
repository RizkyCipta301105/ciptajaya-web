{{-- Pagination admin: tombol Sebelumnya/Berikutnya setinggi 44px supaya mudah disentuh di HP. --}}
@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-stone-600">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            ({{ number_format($paginator->total(), 0, ',', '.') }} data)
        </p>

        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex h-11 cursor-not-allowed items-center rounded-lg border border-stone-200 px-4 text-sm font-bold text-stone-500">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-11 items-center rounded-lg border border-stone-400 px-4 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink">
                    Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-11 items-center rounded-lg border border-stone-400 px-4 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink">
                    Berikutnya
                </a>
            @else
                <span aria-disabled="true" class="inline-flex h-11 cursor-not-allowed items-center rounded-lg border border-stone-200 px-4 text-sm font-bold text-stone-500">
                    Berikutnya
                </span>
            @endif
        </div>
    </nav>
@endif
