{{-- Drawings for the services page. Colours: navy, teal, logo green, gold. --}}
@if ($scene === 'checkout')
<svg viewBox="0 0 320 190" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <rect width="320" height="190" fill="#D8F1EB"/><circle cx="262" cy="36" r="74" fill="#BDE7DD"/>
    <rect x="38" y="34" width="190" height="170" rx="14" fill="#fff"/><path d="M38 48a14 14 0 0 1 14-14h162a14 14 0 0 1 14 14v12H38Z" fill="#10172A"/><circle cx="54" cy="47" r="3.500" fill="#F3B544"/><circle cx="66" cy="47" r="3.500" fill="#08C559"/>
    <rect x="56" y="78" width="58" height="8" rx="4" fill="#C9D3DF"/><rect x="56" y="94" width="104" height="18" rx="5" fill="#10172A"/><rect x="56" y="126" width="154" height="10" rx="5" fill="#E5EAF0"/><rect x="56" y="148" width="154" height="28" rx="14" fill="#009F8B"/>
    <g transform="translate(206 66)"><rect width="80" height="140" rx="15" fill="#10172A"/><rect x="5" y="5" width="70" height="130" rx="11" fill="#fff"/><circle cx="40" cy="50" r="20" fill="#08C559"/><path d="m31 50 6.500 6.500L50 43.500" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><rect x="20" y="82" width="40" height="7" rx="3.500" fill="#10172A"/><rect x="26" y="95" width="28" height="6" rx="3" fill="#C9D3DF"/></g>
</svg>
@elseif ($scene === 'rest_api')
<svg viewBox="0 0 320 190" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <rect width="320" height="190" fill="#10172A"/><circle cx="50" cy="180" r="90" fill="#16213B"/>
    <path d="M92 95h44M184 95h44" stroke="#3C4A68" stroke-width="3" stroke-dasharray="2 8" stroke-linecap="round"/>
    <path d="M28 82a14 14 0 0 1 14-14h36a14 14 0 0 1 14 14v26a14 14 0 0 1-14 14H42a14 14 0 0 1-14-14Z" fill="#fff"/><path d="m53 85-9 10 9 10M67 85l9 10-9 10" fill="none" stroke="#10172A" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="m160 44 44 25.500v51L160 146l-44-25.500v-51Z" fill="#009F8B"/><path d="m160 44 44 25.500L160 95l-44-25.500Z" fill="#22C9B2"/><path d="M160 95v51l44-25.500v-51Z" fill="#00796A"/>
    <g fill="#1F2B49"><rect x="228" y="38" width="66" height="30" rx="9"/><rect x="228" y="80" width="66" height="30" rx="9"/><rect x="228" y="122" width="66" height="30" rx="9"/></g><circle cx="244" cy="53" r="5" fill="#08C559"/><circle cx="244" cy="95" r="5" fill="#F3B544"/><circle cx="244" cy="137" r="5" fill="#22C9B2"/><g fill="#5B6A8C"><rect x="256" y="50" width="27" height="6" rx="3"/><rect x="256" y="92" width="22" height="6" rx="3"/><rect x="256" y="134" width="27" height="6" rx="3"/></g>
</svg>
@elseif ($scene === 'webhooks')
<svg viewBox="0 0 320 190" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <rect width="320" height="190" fill="#FCEFD2"/><circle cx="286" cy="168" r="88" fill="#F9E2B0"/>
    <path d="M86 116C120 40 196 40 232 100" fill="none" stroke="#10172A" stroke-width="3" stroke-dasharray="1 9" stroke-linecap="round"/>
    <circle cx="74" cy="126" r="34" fill="#009F8B"/><path d="m60 126 10 10 19-21" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
    <g transform="translate(124 34) rotate(-6)"><rect width="78" height="50" rx="9" fill="#fff"/><path d="m4 6 35 26L74 6" fill="none" stroke="#10172A" stroke-width="3.500" stroke-linejoin="round"/><circle cx="72" cy="4" r="10" fill="#08C559"/></g>
    <g transform="translate(206 96)"><rect width="78" height="30" rx="8" fill="#10172A"/><rect y="36" width="78" height="30" rx="8" fill="#10172A"/><circle cx="15" cy="15" r="4" fill="#08C559"/><circle cx="15" cy="51" r="4" fill="#08C559"/><path d="M30 15h34M30 51h34" stroke="#4B5A78" stroke-width="5" stroke-linecap="round"/></g>
</svg>
@else
<svg viewBox="0 0 320 190" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <rect width="320" height="190" fill="#063A36"/><circle cx="272" cy="30" r="92" fill="#0A4A44"/>
    <rect x="42" y="36" width="200" height="170" rx="14" fill="#fff"/><rect x="42" y="36" width="46" height="170" rx="14" fill="#10172A"/><g fill="#41506E"><rect x="54" y="56" width="22" height="6" rx="3"/><rect x="54" y="90" width="22" height="6" rx="3"/><rect x="54" y="107" width="22" height="6" rx="3"/></g><rect x="54" y="73" width="22" height="6" rx="3" fill="#08C559"/>
    <rect x="104" y="54" width="44" height="7" rx="3.500" fill="#C9D3DF"/><rect x="104" y="68" width="82" height="15" rx="4" fill="#10172A"/>
    <g fill="#009F8B"><path d="M104 190v-34a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v34ZM128 190v-52a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v52ZM152 190v-42a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v42ZM176 190v-68a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v68ZM200 190v-84a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v84Z"/></g>
    <g transform="translate(212 60)"><rect width="84" height="44" rx="12" fill="#F3B544"/><circle cx="22" cy="22" r="11" fill="#fff"/><path d="M42 17h28M42 28h18" stroke="#10172A" stroke-width="5" stroke-linecap="round"/></g>
</svg>
@endif
