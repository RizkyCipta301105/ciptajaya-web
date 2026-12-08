<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center justify-center px-4 bg-magenta-deep border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-ink active:bg-ink-deep disabled:opacity-50 transition cursor-pointer']) }}>
    {{ $slot }}
</button>
