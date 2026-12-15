@extends('admin.layout')
@section('title', 'Aktivitas Pengelolaan')
@section('content')
<h1>Aktivitas pengelolaan</h1>
<section class="panel">
    <div class="table-scroll" tabindex="0" role="region" aria-label="Catatan aktivitas">
        <table><thead><tr><th>Waktu</th><th>Pelaksana</th><th>Objek</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse($entries as $entry)
            <tr><td>{{ $entry->created_at }}</td><td>{{ $entry->actor_name ?? 'Sistem' }}</td>
                <td>{{ $entry->subject }} #{{ $entry->subject_id }}</td><td>{{ $entry->action }}
                    @if($entry->note)<p style="white-space:pre-wrap">{{ $entry->note }}</p>@endif
                    @php
                        $target = match($entry->subject) {
                            'order' => route('admin.orders.show', $entry->subject_id),
                            'seller-verification' => route('admin.sellers.show', $entry->subject_id),
                            'withdrawal' => route('admin.withdrawals.show', $entry->subject_id),
                            default => null,
                        };
                    @endphp
                    @if($target)<a href="{{ $target }}">Lihat detail dan bukti</a>@endif
                </td></tr>
        @empty
            <tr><td colspan="4">Belum ada aktivitas.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    @include('admin.pagination', ['list' => $entries, 'label' => 'Aktivitas'])
</section>
@endsection
