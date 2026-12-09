@extends('admin.layout')
@section('title', 'Notifikasi Admin')
@section('content')
<div class="dashboard-intro"><div><h1>Notifikasi Admin</h1><p>Pengajuan dan tindak lanjut operasional TaniMart.</p></div></div>
<section class="panel admin-notice-list">
    @forelse($notices as $notice)
        <article class="admin-notice-row {{ $notice->read_at ? '' : 'is-unread' }}">
            <span class="activity-icon">@include('admin.icon', ['icon' => 'bell'])</span>
            <div class="admin-notice-content"><div class="admin-notice-title"><strong>{{ $notice->message }}</strong>@unless($notice->read_at)<span class="queue-count">Belum dibaca</span>@endunless</div>
                <time datetime="{{ $notice->created_at }}">{{ \Illuminate\Support\Carbon::parse($notice->created_at)->timezone('Asia/Singapore')->locale('id')->translatedFormat('d M Y, H:i') }}</time>
            </div>
            <form method="POST" action="{{ route('admin.notices.read', $notice->id) }}">@csrf<button class="action" type="submit">{{ $notice->read_at ? 'Buka detail' : 'Baca & buka detail' }}</button></form>
        </article>
    @empty
        <div class="order-details"><h2>Belum ada notifikasi admin</h2><p class="muted">Pengajuan verifikasi, pencairan, dan pekerjaan operasional akan muncul di sini.</p></div>
    @endforelse
</section>
@include('admin.pagination', ['list' => $notices, 'label' => 'Notifikasi admin'])
@endsection
