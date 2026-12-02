@props(['name'])
@php
    // 24px grid, 1.5 stroke, matching the Gentelella icon style.
    $paths = [
        'home' => '<path d="M3 11l9-7 9 7M5 9.500V20h5v-6h4v6h5V9.500"/>',
        'megaphone' => '<path d="M3 10v4h4l6 4V6l-6 4H3zM17 8a5 5 0 010 8M7 14l1 5h3l-1-5"/>',
        'star' => '<path d="M12 3l2.800 5.700 6.200.900-4.500 4.400 1.100 6.200L12 17.300 6.400 20.200l1.100-6.200L3 9.600l6.200-.900L12 3z"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="4" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="10" width="7" height="11" rx="1.5"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 20c0-3.9 3.1-7 7-7s7 3.1 7 7M16 4.1a4 4 0 010 7.8M22 20c0-3-1.9-5.600-4.500-6.600"/>',
        'user-check' => '<circle cx="9" cy="8" r="4"/><path d="M2 20c0-3.9 3.1-7 7-7s7 3.1 7 7M16 11l2 2 4-4"/>',
        'user-off' => '<circle cx="9" cy="8" r="4"/><path d="M2 20c0-3.9 3.1-7 7-7s7 3.1 7 7M17 8l5 5M22 8l-5 5"/>',
        'restore' => '<path d="M4 4v6h6M4.500 10a8 8 0 111 7"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
        'logs' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h4"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'edit' => '<path d="M4 20h4L19 9a2.800 2.800 0 00-4-4L4 16v4zM13.500 6.500l4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>',
        'refresh' => '<path d="M20 11a8 8 0 00-14.800-3M4 4v4h4M4 13a8 8 0 0014.800 3M20 20v-4h-4"/>',
        'tour' => '<circle cx="12" cy="12" r="9"/><path d="M15.500 8.500l-2 5-5 2 2-5 5-2z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'check' => '<path d="M5 12.500l4.500 4.500L19 7.500"/>',
        'chevron' => '<path d="M9 6l6 6-6 6"/>',
        'alert' => '<path d="M12 4l9 16H3l9-16zM12 10v4M12 17h.01"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
        'compare' => '<path d="M8 4v16M16 4v16M4 8h4M16 8h4M4 16h4M16 16h4"/>',
        'logout' => '<path d="M14 4H6a2 2 0 00-2 2v12a2 2 0 002 2h8M17 8l4 4-4 4M21 12H10"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'icon', 'width' => 18, 'height' => 18]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
