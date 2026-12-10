@props(['tone' => 'dark'])
@php
    $light = $tone === 'light';
@endphp
<svg viewBox="0 0 56 56" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" {{ $attributes }}>
    <rect x="8" y="8" width="40" height="40" rx="3" class="{{ $light ? 'fill-paper' : 'fill-ink' }}"/>
    <path transform="translate(14.48 32.78) scale(0.0168)" class="{{ $light ? 'fill-ink' : 'fill-paper' }}" d="M470 12Q327 12 233 -28Q139 -69 92 -148Q45 -227 45 -344Q45 -516 153 -608Q262 -700 472 -700Q588 -700 675 -663Q763 -627 812 -560Q862 -494 862 -405H628Q628 -442 608 -470Q588 -498 553 -514Q517 -530 468 -530Q408 -530 369 -508Q330 -485 312 -447Q293 -409 293 -361V-328Q293 -282 312 -243Q330 -204 368 -181Q405 -158 464 -158Q518 -158 556 -173Q594 -188 614 -215Q635 -242 635 -279H862Q862 -193 815 -127Q769 -61 681 -25Q593 12 470 12ZM1235 12Q1131 12 1058 -15Q985 -42 947 -99Q909 -157 909 -249V-263H1137V-246Q1137 -198 1160 -178Q1183 -158 1226 -158Q1276 -158 1299 -181Q1322 -205 1322 -261V-688H1565V-266Q1565 -169 1525 -107Q1486 -46 1412 -17Q1338 12 1235 12Z"/>
    <circle cx="41" cy="40" r="3" class="fill-magenta"/>
    <path d="M1 8h5M8 1v5M55 8h-5M48 1v5M1 48h5M8 55v-5M55 48h-5M48 55v-5" fill="none" stroke-width="1.5" class="{{ $light ? 'stroke-paper' : 'stroke-ink' }}"/>
</svg>
