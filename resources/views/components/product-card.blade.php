@props(['product'])

@php
    $startingPrice = $product->startingPrice();
    $hasTiers = $product->hasWholesaleTiers();
@endphp

<a href="{{ route('products.show', $product) }}"
   class="group flex h-full flex-col rounded-xl border border-stone-300 bg-white p-3 transition hover:border-ink sm:p-4">
    <div class="crop-marks text-stone-400 m-2 group-hover:text-ink">
        <img
            src="{{ $product->thumbnail ?: '/images/products/product-card.svg' }}"
            alt=""
            width="400"
            height="400"
            loading="lazy"
            onerror="this.onerror=null;this.src='/images/products/product-card.svg'"
            class="aspect-square w-full rounded-sm bg-paper object-cover"
        >
    </div>

    <div class="mt-3 flex flex-1 flex-col">
        <p class="text-xs text-stone-600">{{ $product->category?->name }}</p>
        <h3 class="mt-1 line-clamp-2 text-sm font-bold leading-snug text-ink group-hover:underline">
            {{ $product->name }}
        </h3>

        <div class="mt-auto pt-3">
            <p class="tabular text-lg font-extrabold leading-tight text-ink">
                @if ($hasTiers)<span class="text-xs font-medium text-stone-600">mulai </span>@endif
                Rp{{ number_format($startingPrice, 0, ',', '.') }}<span class="text-xs font-medium text-stone-600"> / {{ $product->unit_label }}</span>
            </p>
            <p class="mt-1 text-xs text-stone-600">
                {{ $product->leadTimeLabel() }}
                @if ($product->sold_count > 0)
                    <span aria-hidden="true">, </span><span class="sr-only">. </span>dipesan {{ number_format($product->sold_count, 0, ',', '.') }} kali
                @endif
            </p>
        </div>
    </div>
</a>
