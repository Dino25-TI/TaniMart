@extends('admin.layout')
@section('title', 'Tindak Lanjut')
@section('content')
<h1>Tindak lanjut</h1>
<p>Pesanan melewati {{ config('marketplace.seller_processing_hours') }} jam dan pengajuan yang perlu ditangani.</p>
@foreach(['orders' => 'Pemrosesan penjual', 'verifications' => 'Verifikasi penjual', 'complaints' => 'Komplain dan retur', 'withdrawals' => 'Pencairan'] as $kind => $label)
    <section class="panel">
        <div class="panel-heading"><h2>{{ $label }}</h2><span>{{ $queues[$kind]->total() }} kasus</span></div>
        @forelse($queues[$kind] as $row)
            <div class="panel-heading">
                <span>
                    @if($kind === 'orders')
                        {{ $row->order_number }} · Dibayar {{ $row->paid_at->format('d/m/Y H:i') }}
                    @elseif($kind === 'verifications')
                        {{ $row->user->name }} · Diajukan {{ $row->created_at->format('d/m/Y H:i') }}
                    @elseif($kind === 'complaints')
                        {{ $row->order->order_number }} · {{ $row->status_label }}
                    @else
                        {{ $row->seller->name }} · {{ $row->status_label }}
                    @endif
                </span>
                @php($path = match($kind) {
                    'orders' => route('admin.orders.show', $row),
                    'verifications' => route('admin.sellers.show', $row),
                    'complaints' => route('orders.resolution', $row->order),
                    default => route('admin.withdrawals.show', $row),
                })
                <a class="action" href="{{ $path }}">Periksa</a>
            </div>
        @empty
            <p class="order-details">Tidak ada kasus melewati batas waktu.</p>
        @endforelse
        @include('admin.pagination', ['list' => $queues[$kind], 'label' => $label])
    </section>
@endforeach
@endsection
