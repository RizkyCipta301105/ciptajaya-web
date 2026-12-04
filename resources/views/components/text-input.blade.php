@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 rounded-lg shadow-xs focus:border-ink focus:ring-2 focus:ring-ink/20 disabled:bg-stone-100 disabled:text-stone-500']) }}>
