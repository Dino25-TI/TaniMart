<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->order_number }} | TaniMart</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #effdf1;
            color: #1e293b;
            margin: 0;
            padding: 2rem 1rem;
        }

        .invoice-card {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(4, 68, 44, 0.08);
            border: 1px solid #d9ebdf;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .brand-logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: #04442c;
        }

        .invoice-meta {
            text-align: right;
            font-size: 0.9rem;
            color: #64748b;
        }

        .invoice-meta strong {
            font-size: 1.1rem;
            color: #0f172a;
            display: block;
            margin-bottom: 4px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }

        @media (max-width: 640px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .invoice-meta,
            .info-block[style*="text-align: right"] {
                text-align: left !important;
            }
        }

        .info-block h4 {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin: 0 0 0.5rem;
        }

        .info-block p {
            margin: 0 0 4px;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
        }

        th {
            background: #f1f5f9;
            padding: 0.75rem 1rem;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
            text-align: left;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.92rem;
        }

        .total-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 2rem;
        }

        .total-table {
            width: 320px;
        }

        .total-table td {
            padding: 6px 12px;
            border: none;
        }

        .total-grand {
            font-size: 1.25rem;
            font-weight: 800;
            color: #04442c;
            border-top: 2px solid #e2e8f0 !important;
            padding-top: 10px !important;
        }

        .print-toolbar {
            max-width: 800px;
            margin: 0 auto 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-print {
            background: #04442c;
            color: #fff;
            border: none;
            padding: 0.65rem 1.4rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-back {
            color: #365446;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none; }
            .invoice-card { box-shadow: none; border: none; padding: 0; }
        }
    </style>
</head>
<body>

    <div class="print-toolbar">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('pesanan.saya') }}" class="btn-back">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
        </button>
    </div>

    <div class="invoice-card">
        @if($sellerInvoice ?? false)
            <p>Rincian item milik toko Anda.</p>
        @endif
        <div class="invoice-header">
            <div>
                <div class="brand-logo">🌱 TaniMart</div>
                <p style="margin: 4px 0 0; color: #64748b; font-size: 0.85rem;">Marketplace Pertanian &amp; Kebutuhan Kebun Modern</p>
            </div>
            <div class="invoice-meta">
                <strong>INVOICE PESANAN</strong>
                <span>{{ $order->order_number }}</span>
                <div>Tanggal: {{ $order->created_at ? $order->created_at->format('d M Y, H:i') : '-' }}</div>
                <div style="margin-top: 4px; font-weight: 700; color: {{ $order->status_info['color'] }};">
                    STATUS: {{ strtoupper($order->status_info['label']) }}
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h4>Penerima Pesanan:</h4>
                <p><strong>{{ $order->customer_name }}</strong></p>
                <p><i class="fa-solid fa-phone" style="color: #64748b;"></i> {{ $order->customer_phone }}</p>
                <p><i class="fa-solid fa-location-dot" style="color: #ef4444;"></i> {{ $order->customer_address }}</p>
            </div>
            <div class="info-block" style="text-align: right;">
                <h4>Metode &amp; Pengiriman:</h4>
                <p>Metode Pembayaran: <strong>{{ $order->payment_method ?? 'Transfer Bank' }}</strong></p>
                <p>Jasa Pengiriman: <strong>{{ $order->shipping_courier ?? 'Kurir TaniExpress' }}</strong></p>
                @if($order->tracking_number)
                    <p>No. Resi: <strong>{{ $order->tracking_number }}</strong></p>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item Produk</th>
                    <th>Penjual / Toko</th>
                    <th style="text-align: center;">Kuantitas</th>
                    <th style="text-align: right;">Harga Satuan</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td><strong>{{ $item->product_name }}</strong></td>
                        <td>{{ $item->seller ? $item->seller->name : 'Mitra TaniMart' }}</td>
                        <td style="text-align: center;">{{ $item->quantity }}</td>
                        <td style="text-align: right;">Rp{{ number_format($item->price, 0, ',', '.') }}</td>
                        <td style="text-align: right; font-weight: 700;">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total-box">
            <table class="total-table">
                <tr>
                    <td style="color: #64748b;">Total Belanja:</td>
                    <td style="text-align: right; font-weight: 700;">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b;">Biaya Pengiriman:</td>
                    <td style="text-align: right; color: #166534; font-weight: 700;">GRATIS (Promo Kebun)</td>
                </tr>
                <tr>
                    <td class="total-grand">Total Bayar:</td>
                    <td class="total-grand" style="text-align: right;">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>

        <div style="border-top: 1px dashed #cbd5e1; padding-top: 1rem; font-size: 0.8rem; color: #64748b; text-align: center;">
            Terima kasih telah berbelanja di TaniMart! Tumbuh bersama, panen bersama. 🌾
        </div>
    </div>

</body>
</html>
