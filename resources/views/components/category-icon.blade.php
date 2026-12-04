@props(['icon' => 'printer'])

@switch($icon)
    @case('flag')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 21V4m0 0h13l-2 4 2 4H4" />
        </svg>
        @break
    @case('tag')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M3 11V5a2 2 0 012-2h6l9 9-7 7-9-9z" />
        </svg>
        @break
    @case('id-card')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm4 4h4m-4 3h6m4-3h2" />
        </svg>
        @break
    @case('document')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1zm6 0v5h5" />
        </svg>
        @break
    @case('gift')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 12v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8m16 0H4m16 0V8a1 1 0 00-1-1H5a1 1 0 00-1 1v4m8-5v14m0-14c-1.5-2.5-4.5-2-4.5 0S10.5 7 12 7zm0 0c1.5-2.5 4.5-2 4.5 0S13.5 7 12 7z" />
        </svg>
        @break
    @case('pencil')
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.5 4.5l4 4L8 20H4v-4L15.5 4.5zM13 7l4 4" />
        </svg>
        @break
    @default
        <svg {{ $attributes->merge(['class' => 'h-4 w-4 shrink-0']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 9V4h12v5M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-2-4H8v6h8v-6z" />
        </svg>
@endswitch
