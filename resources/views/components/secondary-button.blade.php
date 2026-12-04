<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-white border border-stone-300 rounded-lg font-semibold text-sm text-stone-800 hover:border-ink hover:bg-stone-50 active:bg-stone-100 disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
