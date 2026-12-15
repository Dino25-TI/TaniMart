@extends('admin.layout')

@section('title', 'Verifikasi Penjual')

@section('content')
    <h1>Verifikasi penjual</h1>
    @include('admin.queue-filters', ['queueType' => 'verifications'])
    <section class="panel" aria-label="Daftar pengajuan verifikasi penjual">
        <div class="panel-heading"><span>{{ $verifications->total() }} pengajuan</span></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Pengajuan penjual">
            <table>
                <thead><tr><th scope="col">Akun</th><th scope="col">Tanggal pengajuan</th><th scope="col">Status</th><th>Admin peninjau</th><th>Umur pengajuan</th><th scope="col">Detail</th></tr></thead>
                <tbody>
                    @forelse($verifications as $verification)
                        <tr>
                            <td>{{ $verification->user->name }}<small>{{ $verification->user->email }}</small></td>
                            <td>{{ $verification->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="badge">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$verification->status] }}</span></td>
                            <td>{{ $verification->reviewer?->name ?? 'Belum ditinjau admin' }}</td>
                            <td>@include('admin.queue-age', ['started'=>$verification->created_at, 'closed'=>$verification->status !== 'pending', 'ended'=>$verification->reviewed_at])</td>
                            <td><a class="action" href="{{ route('admin.sellers.show', $verification) }}">Lihat pengajuan</a></td>
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="6">Tidak ada pengajuan penjual sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination', ['list' => $verifications, 'label' => 'Pengajuan penjual'])
    </section>
@endsection
