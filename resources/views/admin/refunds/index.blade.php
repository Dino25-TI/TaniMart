@extends('admin.layout')

@section('title', 'Antrean Refund')

@section('content')
    <h1>Antrean refund</h1>
    @include('admin.queue-filters', ['queueType' => 'refunds'])
    <section class="panel" aria-label="Pengembalian dana yang belum selesai">
        <div class="panel-heading"><span>{{ $orders->total() }} pengembalian dana sesuai filter</span></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar refund">
            <table>
                <thead>
                    <tr><th scope="col">Pesanan</th><th scope="col">Pembayaran</th><th scope="col">Nominal</th><th scope="col">Status</th><th>Admin konfirmasi</th><th>Umur pesanan</th></tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td><a class="order-number" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td>{{ $order->payment_method ?? '–' }}</td>
                            <td class="nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge">{{ $order->refund_status_label }}</span>
                                @if($order->canRecordManualRefund())
                                    <small>Transfer manual perlu ditangani admin.</small>
                                @elseif($order->refund_note)
                                    <small>{{ $order->refund_note }}</small>
                                @elseif(!filter_var(config('midtrans.auto_refunds'), FILTER_VALIDATE_BOOLEAN))
                                    <small>Refund otomatis belum aktif.</small>
                                @endif
                            </td>
                            <td>{{ $owners[$order->refund_confirmed_by] ?? 'Belum dikonfirmasi admin' }}</td>
                            <td>@include('admin.queue-age', ['started'=>$order->created_at, 'closed'=>$order->refund_status === 'completed', 'ended'=>$order->refund_completed_at])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Tidak ada pengembalian dana sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination', ['list' => $orders, 'label' => 'Refund'])
    </section>
@endsection
