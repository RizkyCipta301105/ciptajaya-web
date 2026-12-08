<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center justify-center px-5 py-2.5 bg-ink border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-ink-deep active:bg-ink-deep disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
