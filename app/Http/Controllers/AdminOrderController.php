<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    private const STATUSES = [
        'belum_bayar' => ['Belum bayar', ['belum_bayar', 'pending']],
        'dikemas' => ['Dikemas', ['dikemas']],
        'diproses' => ['Diproses', ['diproses']],
        'dikirim' => ['Dikirim', ['dikirim']],
        'selesai' => ['Selesai', ['selesai']],
        'dibatalkan' => ['Dibatalkan', ['dibatalkan', 'batal']],
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9-]+$/'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);

        $query = Order::withCount('items');

        if (($filters['q'] ?? null) !== null) {
            $query->where('order_number', 'like', '%' . strtoupper($filters['q']) . '%');
        }

        if (!empty($filters['status'])) {
            $query->whereIn('status', self::STATUSES[$filters['status']][1]);
        }

        $orders = $query->latest()->orderByDesc('id')->paginate(15)->appends($filters);
        $statuses = array_map(static fn (array $status) => $status[0], self::STATUSES);

        return view('admin.orders.index', compact('orders', 'statuses', 'filters'));
    }

    public function show(Order $order)
    {
        $order->load(['items.seller', 'cancellationApprovals.seller']);

        $payment = DB::table('midtrans_payments')->where('order_id', $order->id)->first([
            'transaction_status',
            'gateway_transaction_id',
            'gross_amount',
            'paid_at',
        ]);

        return view('admin.orders.show', compact('order', 'payment'));
    }
}
