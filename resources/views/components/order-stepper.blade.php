@props(['current' => 1])

@php
    $steps = [
        1 => 'Keranjang',
        2 => 'Checkout',
        3 => 'Pembayaran',
        4 => 'Proses',
        5 => 'Selesai',
    ];
@endphp

<nav aria-label="Tahapan pemesanan" class="mb-6 rounded-2xl border border-stone-200 bg-white px-4 py-3.5 shadow-2xs">
    <ol class="grid grid-cols-5 gap-2">
        @foreach ($steps as $number => $label)
            @php
                $isActive = $number === (int) $current;
                $isDone = $number < (int) $current;
            @endphp
            <li
                @if ($isActive) aria-current="step" @endif
                class="flex flex-col items-center text-center sm:flex-row sm:justify-center sm:gap-2 sm:text-left"
            >
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-extrabold {{ $isActive ? 'bg-magenta text-white' : ($isDone ? 'bg-ink text-white' : 'bg-stone-100 text-stone-500') }}">
                    {{ $isDone ? '✓' : $number }}
                </span>
                <span class="mt-1 text-xs font-bold sm:mt-0 sm:text-xs {{ $isActive ? 'text-magenta' : ($isDone ? 'text-ink' : 'text-stone-500') }}">
                    {{ $label }}
                </span>
            </li>
        @endforeach
    </ol>
</nav>
