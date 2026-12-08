@extends('admin.layout')

@section('title', 'Pesanan ' . $order->order_number)

@section('content')
    @php($status = $order->status_info)
    <a class="back-link" href="{{ route('admin.orders.index') }}">← Daftar pesanan</a>
    <header class="order-heading">
        <div>
            <h1>{{ $order->order_number }}</h1>
            <span class="badge" style="color: {{ $status['color'] }}; background: {{ $status['bg'] }}">{{ $status['label'] }}</span>
        </div>
        <a class="action" href="{{ route('pesanan.invoice', $order) }}">Lihat invoice</a>
    </header>

    <div class="order-detail-grid">
        <section class="panel order-details">
            <h2>Pesanan dan pengiriman</h2>
            <dl>
                <dt>Pembeli</dt><dd>{{ $order->customer_name }}</dd>
                <dt>Dibuat</dt><dd>{{ $order->created_at?->format('d/m/Y H:i') ?? '–' }}</dd>
                <dt>Total</dt><dd>Rp {{ number_format($order->total, 0, ',', '.') }}</dd>
                <dt>Kurir</dt><dd>{{ $order->shipping_courier ?? '–' }}</dd>
                <dt>Nomor resi</dt><dd>{{ $order->tracking_number ?? '–' }}</dd>
                <dt>Dikirim</dt><dd>{{ $order->shipped_at?->format('d/m/Y H:i') ?? '–' }}</dd>
                <dt>Selesai</dt><dd>{{ $order->completed_at?->format('d/m/Y H:i') ?? '–' }}</dd>
            </dl>
        </section>

        <section class="panel order-details">
            <h2>Pembayaran</h2>
            <dl>
                <dt>Metode</dt><dd>{{ $order->payment_method ?? '–' }}</dd>
                <dt>Pembayaran tercatat</dt><dd>{{ $order->paid_at?->format('d/m/Y H:i') ?? '–' }}</dd>
                @if($payment)
                    <dt>Status Midtrans</dt><dd>{{ $payment->transaction_status }}</dd>
                    <dt>ID transaksi Midtrans</dt><dd>{{ $payment->gateway_transaction_id ?? '–' }}</dd>
                    <dt>Nominal Midtrans</dt><dd>Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}</dd>
                    <dt>Waktu bayar Midtrans</dt><dd>{{ $payment->paid_at ? \Illuminate\Support\Carbon::parse($payment->paid_at)->format('d/m/Y H:i') : '–' }}</dd>
                @endif
                <dt>Pengembalian dana</dt>
                <dd>{{ $order->refund_status === 'pending' ? 'Perlu diproses' : ($order->refund_status ?? '–') }}</dd>
            </dl>
            @unless($payment)
                <p class="muted">Belum ada catatan pembayaran Midtrans untuk pesanan ini.</p>
            @endunless
        </section>
    </div>

    <section class="panel">
        <div class="panel-heading"><h2>Produk dipesan</h2></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Produk dipesan">
            <table>
                <thead>
                    <tr><th scope="col">Produk</th><th scope="col">Penjual</th><th scope="col">Jumlah</th><th scope="col">Subtotal</th></tr>
                </thead>
                <tbody>
                    @forelse($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $item->seller?->name ?? '–' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td class="nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada catatan produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel order-details">
        <h2>Pembatalan</h2>
        <dl>
            <dt>Alasan terakhir</dt><dd>{{ $order->cancellation_reason ?? '–' }}</dd>
            <dt>Jumlah pengajuan</dt><dd>{{ (int) $order->cancellation_attempts }}</dd>
            <dt>Retry Midtrans</dt><dd>{{ (int) $order->midtrans_cancel_attempts }}</dd>
        </dl>
        @if($order->cancellationApprovals->isNotEmpty())
            <h3>Keputusan penjual yang tercatat</h3>
            <ul class="approval-list">
                @foreach($order->cancellationApprovals as $approval)
                    <li>
                        {{ $approval->seller?->name ?? 'Penjual' }} ·
                        {{ ['pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$approval->status] ?? $approval->status }}
                        <small>{{ $approval->updated_at?->format('d/m/Y H:i') }}</small>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
