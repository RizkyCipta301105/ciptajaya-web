@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-11 border border-stone-400 bg-white px-3.5 text-sm text-stone-900 rounded-lg shadow-xs focus:border-ink focus:ring-2 focus:ring-ink/20 disabled:bg-stone-100 disabled:text-stone-500']) }}>
