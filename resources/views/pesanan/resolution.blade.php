<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penyelesaian Pesanan | TaniMart</title>
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
@include('partials.navbar')
<main class="verification-main">
    <h1>{{ $order->order_number }}</h1>
    @if(session('success'))<p class="notice notice-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="notice notice-error" role="alert">{{ $errors->first() }}</p>@endif
    <section class="panel order-details">
        <h2>Pengiriman</h2>
        <p>{{ $order->shipping_courier }} · {{ $order->tracking_number ?? 'Belum ada resi' }}</p>
        @if($order->delivered_at)
            <p>Barang dicatat tiba {{ $order->delivered_at->format('d/m/Y H:i') }}. Masa komplain {{ config('marketplace.complaint_days') }} hari sejak waktu tersebut.</p>
            <a class="action" href="{{ route('orders.resolution.proof', [$order, 'delivery']) }}" target="_blank" rel="noopener">Bukti penerimaan</a>
        @elseif(auth()->user()->isAdmin() && $order->status === 'dikirim')
            <form class="verification-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.orders.delivered', $order) }}">
                @csrf
                <label>Bukti barang diterima dari kurir<input name="proof" type="file" accept="image/jpeg,image/png" required></label>
                <button class="action action-primary" type="submit">Catat barang tiba</button>
            </form>
        @endif
    </section>
    @if($order->complaint)
        <section class="panel order-details">
            <h2>{{ $order->complaint->status_label }}</h2>
            <p>{{ $order->complaint->reason }}</p>
            <p>{{ $order->complaint->review_note }}</p>
            @foreach($responses as $response)
                <div class="notice"><strong>Tanggapan {{ $response->seller_name ?? 'Penjual' }}</strong>
                    <p style="white-space:pre-wrap">{{ $response->response }}</p><small>{{ $response->created_at }}</small></div>
            @endforeach
            @if($order->items()->where('seller_id', auth()->id())->exists()
                && in_array($order->complaint->status, \App\Models\OrderComplaint::OPEN, true)
                && !$responses->contains('seller_id', auth()->id()))
                <form class="verification-form" method="POST" action="{{ route('orders.complaint.respond', $order) }}">
                    @csrf
                    <label>Tanggapan penjual<textarea name="response" minlength="5" maxlength="2000" required>{{ old('response') }}</textarea></label>
                    <button class="action" type="submit">Kirim tanggapan</button>
                </form>
            @endif
            @if($order->refund_status)
                <p>{{ $order->refund_status_label }}</p>
                @if($order->refund_status === 'completed' && $order->refund_proof_path && (auth()->user()->isAdmin() || (int) auth()->id() === (int) $order->user_id))
                    <a class="action" href="{{ route('refund.proof', $order) }}">Bukti refund</a>
                @endif
            @endif
            <a class="action" href="{{ route('orders.resolution.proof', [$order, 'complaint']) }}" target="_blank" rel="noopener">Bukti komplain</a>
            @if(auth()->user()->isAdmin() && in_array($order->complaint->status, \App\Models\OrderComplaint::OPEN, true))
                <form class="verification-form" method="POST" action="{{ route('admin.orders.complaint.review', $order) }}">
                    @csrf
                    <label>Keputusan<select name="decision">
                        @if($order->complaint->status === 'pending')
                            <option value="rejected">Tolak komplain</option>
                            <option value="return_required">Setujui retur barang</option>
                        @endif
                        <option value="refund">Setujui refund tanpa retur</option>
                    </select></label>
                    <label>Alasan dan petunjuk, termasuk alamat retur jika diperlukan<textarea name="review_note" maxlength="500" required></textarea></label>
                    <button class="action action-primary" type="submit">Simpan keputusan</button>
                </form>
            @endif
            @if((int) auth()->id() === (int) $order->user_id && $order->complaint->status === 'return_required')
                <form class="verification-form" method="POST" action="{{ route('orders.return.ship', $order) }}">@csrf
                    <label>Kurir dan resi pengiriman retur<input name="return_tracking" maxlength="100" required></label>
                    <button class="action" type="submit">Catat pengiriman retur</button>
                </form>
            @endif
            @if($order->complaint->return_tracking)<p>Retur {{ $order->complaint->return_tracking }}</p>@endif
            @if($order->items()->where('seller_id', auth()->id())->exists() && $order->complaint->status === 'return_shipped')
                <form method="POST" action="{{ route('orders.return.receive', $order) }}">@csrf
                    <label><input type="checkbox" required> Barang retur sudah saya terima.</label>
                    <button class="action" type="submit">Konfirmasi retur diterima</button>
                </form>
            @endif
        </section>
    @elseif((int) auth()->id() === (int) $order->user_id && $order->status === 'dikirim')
        <form class="panel order-details verification-form" method="POST" enctype="multipart/form-data" action="{{ route('orders.complain', $order) }}">
            @csrf
            <h2>Ajukan komplain</h2>
            <label>Masalah yang dialami<textarea name="reason" maxlength="2000" required></textarea></label>
            <label>Foto bukti JPG/PNG, maksimal 3 MB<input name="evidence" type="file" accept="image/jpeg,image/png" required></label>
            <button class="action action-primary" type="submit">Kirim komplain</button>
        </form>
    @endif
</main>
</body></html>
