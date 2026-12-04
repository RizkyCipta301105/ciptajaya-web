<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2.5 bg-rose-700 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-rose-800 active:bg-rose-900 disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
