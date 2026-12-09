@extends('admin.layout')

@section('title', 'Pesanan ' . $order->order_number)

@section('content')
    @php($status = $order->status_info)
    <a class="back-link" href="{{ route('admin.orders.index') }}">← Daftar pesanan</a>
    <header class="order-heading">
        <a class="action" href="{{ route('orders.resolution', $order) }}">Pengiriman dan komplain</a>
        <div>
            <h1>{{ $order->order_number }}</h1>
            <span class="badge" style="color: {{ $status['color'] }}; background: {{ $status['bg'] }}">{{ $status['label'] }}</span>
        </div>
        <a class="action" href="{{ route('pesanan.invoice', $order) }}">Lihat invoice</a>
    </header>
    @if(session('success'))
        <p class="notice notice-success" role="status">{{ session('success') }}</p>
    @endif
    @if(session('error') || $errors->any())
        <p class="notice notice-error" role="alert">{{ session('error') ?? $errors->first() }}</p>
    @endif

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
                <dd>{{ $order->refund_status === 'pending' ? 'Perlu diproses' : ($order->refund_status_label ?? '–') }}</dd>
                @if($order->refund_reference)
                    <dt>Referensi refund</dt><dd>{{ $order->refund_reference }}</dd>
                @endif
                @if($order->refund_completed_at)
                    <dt>Refund selesai</dt><dd>{{ $order->refund_completed_at->format('d/m/Y H:i') }}</dd>
                @endif
            </dl>
            @unless($payment)
                <p class="muted">Belum ada catatan pembayaran Midtrans untuk pesanan ini.</p>
            @endunless
        </section>
    </div>

    @if($order->refund_proof_path)
        <p><a class="action" href="{{ route('refund.proof', $order) }}" target="_blank" rel="noopener">Lihat bukti transfer refund</a></p>
    @endif
    @if($order->canRecordManualRefund())
        @php($refundBuyer = $order->user)
        <section class="panel order-details">
            <h2>Rekening tujuan refund pembeli</h2>
            @if($refundBuyer?->hasRefundAccount())
                <dl>
                    <dt>Bank</dt><dd>{{ $refundBuyer->refund_bank }}</dd>
                    <dt>Pemilik</dt><dd>{{ $refundBuyer->refund_account_holder }}</dd>
                    <dt>Nomor rekening</dt><dd>{{ $refundBuyer->refund_account_number }}</dd>
                </dl>
            @else
                <p>Pembeli perlu melengkapi rekening refund di profil sebelum transfer dapat dicatat.</p>
            @endif
        </section>
        @if($refundBuyer?->hasRefundAccount())
        <form action="{{ route('admin.refunds.complete', $order) }}" method="POST" enctype="multipart/form-data" class="panel order-details verification-form"
              data-confirm="Catat refund ini hanya jika transfer sudah berhasil. Lanjutkan?">
            @csrf
            <h2>Catat transfer refund</h2>
            <p>Gunakan setelah dana benar-benar ditransfer. Form ini hanya mencatat bukti, tanpa mengirim uang.</p>
            <div class="verification-fields">
                <label>Nominal yang ditransfer
                    <input name="amount" type="number" min="1" step="1" inputmode="numeric" required>
                </label>
                <label>Nomor referensi transfer
                    <input name="refund_reference" maxlength="100" required>
                </label>
                <label>Screenshot bukti transfer
                    <input name="refund_proof" type="file" accept="image/jpeg,image/png" required>
                    <small>JPG atau PNG, maksimal 3 MB. Pembeli dapat melihat bukti ini.</small>
                </label>
            </div>
            <label><input type="checkbox" name="recipient_confirmed" value="1" required> Rekening tujuan dan nominal sudah saya cocokkan dengan bukti transfer.</label>
            <button type="submit" class="action action-primary">Catat refund selesai</button>
        </form>
        @endif
    @endif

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
