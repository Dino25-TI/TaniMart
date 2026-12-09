@php
    $paths = [
        'house' => 'm3 10 9-7 9 7M5 9v12h5v-7h4v7h5V9',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'box' => 'm12 3 9 5-9 5-9-5 9-5Zm-9 5v10l9 5 9-5V8M12 13v10M7.5 5.5l9 5',
        'box-archive' => 'M3 3h18v5H3zM5 8v13h14V8M9 12h6',
        'bag-shopping' => 'M5 7h14l1 14H4L5 7Zm4 2V5a3 3 0 0 1 6 0v4',
        'shield-halved' => 'M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Zm-4 9 3 3 5-6',
        'money-bill-transfer' => 'M3 5h18v12H3zM7 9h1M16 13h1M14 11a2 2 0 1 1-4 0 2 2 0 0 1 4 0M5 21h14m-2-2 2 2-2 2',
        'money-bill-wave' => 'M3 5h18v14H3zM7 9h1M16 15h1M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'wallet' => 'M20 7H5a2 2 0 0 1 0-4h14v4M5 7H3v14h18V7h-1Zm10 5h6v5h-6zM17 14.5h.01',
        'receipt' => 'M5 3v18l3-2 4 2 4-2 3 2V3l-3 2-4-2-4 2-3-2Zm4 6h6m-6 4h6',
        'clipboard' => 'M9 4H5v18h14V4h-4M9 2h6v5H9zM8 12h8m-8 4h5',
        'calendar-check' => 'M3 5h18v16H3zM7 2v6m10-6v6M3 10h18m-13 5 3 3 5-5',
        'calendar' => 'M3 5h18v16H3zM7 2v6m10-6v6M3 10h18',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
        'clock-rotate-left' => 'M3 10a9 9 0 1 1 1 8M3 4v6h6m3-3v6l4 2',
        'store' => 'M3 10h18l-2-7H5l-2 7Zm1 0v11h16V10M9 21v-7h6v7M8 3l-1 7m9-7 1 7',
        'leaf' => 'M20 3C8 2 3 8 5 15c1 4 6 6 10 3 4-3 5-9 5-15ZM4 21 15 10',
        'bars' => 'M4 6h16M4 12h16M4 18h16',
        'chevron-down' => 'm6 9 6 6 6-6',
    ];
@endphp
<svg class="admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$icon] ?? $paths['box'] }}"/></svg>
