@php
    $ageEnd = $ended ?? now();
    $hours = max(0, $started?->diffInHours($ageEnd) ?? 0);
    $overdue = !($closed ?? false) && $hours >= config('marketplace.review_reminder_hours',48);
@endphp
<span class="badge {{ $overdue ? 'badge-waiting' : '' }}">{{ $hours >= 24 ? (int) floor($hours/24).' hari '.($hours%24).' jam' : $hours.' jam' }}</span>
@if($overdue)<small>Terbuka lebih dari {{ config('marketplace.review_reminder_hours',48) }} jam</small>@endif
