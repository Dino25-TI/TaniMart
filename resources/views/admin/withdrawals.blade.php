@extends('admin.layout')
@section('title', 'Pencairan Penjual')
@section('content')
    <h1>Pencairan penjual</h1>
    <p class="muted">Buka detail pengajuan untuk memeriksa rekening, mengambil penanganan, dan mencatat keputusan.</p>
    @include('admin.queue-filters', ['queueType' => 'withdrawals'])
    @if(session('success'))<p class="notice notice-success" role="status">{{ session('success') }}</p>@endif
    @if(session('error'))<p class="notice notice-error" role="alert">{{ session('error') }}</p>@endif
    <section class="panel">
        <div class="panel-heading"><span>{{ $withdrawals->total() }} pengajuan sesuai filter</span></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pencairan">
            <table>
                <thead><tr><th>Pengajuan</th><th>Penjual</th><th>Nominal</th><th>Rekening</th><th>Status</th><th>Penanggung jawab</th><th>Umur pengajuan</th><th></th></tr></thead>
                <tbody>
                @forelse($withdrawals as $withdrawal)
                    <tr>
                        <td>#{{ $withdrawal->id }}<small>{{ $withdrawal->created_at->format('d/m/Y H:i') }}</small></td>
                        <td>{{ $withdrawal->seller->name }}@if($withdrawal->is_sandbox)<small>Sandbox</small>@endif</td>
                        <td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
                        <td>{{ $withdrawal->bank_name }}</td>
                        <td><span class="badge">{{ $withdrawal->status_label }}</span></td>
                        <td>{{ $owners[$withdrawal->claimed_by] ?? 'Belum diambil' }}@if($withdrawal->claimed_at)<small>Diambil {{ $withdrawal->claimed_at->format('d/m/Y H:i') }}</small>@endif</td>
                        <td>@include('admin.queue-age', ['started'=>$withdrawal->created_at, 'closed'=>in_array($withdrawal->status,['completed','rejected']), 'ended'=>$withdrawal->reviewed_at])</td>
                        <td><a class="action" href="{{ route('admin.withdrawals.show', $withdrawal) }}">Lihat detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">Tidak ada pengajuan pencairan sesuai filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @include('admin.pagination', ['list' => $withdrawals, 'label' => 'Pencairan'])
@endsection
