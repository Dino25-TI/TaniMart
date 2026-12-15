<div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pesanan">
    <table>
        <thead>
            <tr>
                <th scope="col">Nomor pesanan</th>
                <th scope="col">Pembeli</th>
                <th scope="col">Total</th>
                <th scope="col">Status</th>
                <th scope="col">Dokumen</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php($status = $order->status_info)
                <tr>
                    <td>
                        <a class="order-number" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                        <small>{{ $order->created_at?->format('d/m/Y H:i') }}</small>
                    </td>
                    <td>{{ $order->customer_name }}<small>{{ $order->items_count }} item</small></td>
                    <td class="nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td><span class="badge" style="color: {{ $status['color'] }}; background: {{ $status['bg'] }}">{{ $status['label'] }}</span></td>
                    <td><a class="action" href="{{ route('pesanan.invoice', $order) }}">Invoice</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Tidak ada pesanan yang ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
