<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class AdminRefundController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->whereIn('status', ['dibatalkan', 'batal'])
            ->whereNotNull('paid_at')
            ->whereNotNull('refund_status');
        $orders = app(\App\Services\AdminQueue::class)->apply($query, $request, 'refunds')->paginate(15)->withQueryString();
        $owners = \App\Models\User::whereIn('id', $orders->pluck('refund_confirmed_by')->filter())->pluck('name', 'id');

        return view('admin.refunds.index', compact('orders', 'owners'));
    }

    public function complete(Request $request, Order $order)
    {
        $data = $request->validate([
            'refund_reference' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1'],
            'refund_proof' => ['required', 'image', 'mimes:jpeg,png', 'max:3072', new \App\Rules\SafeUpload()],
            'recipient_confirmed' => ['required', 'accepted'],
        ]);

        $path = 'refund-proofs/' . Str::uuid() . '.enc';
        $file = $request->file('refund_proof');
        try {
            $saved = DB::transaction(function () use ($request, $order, $data, $path, $file) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $buyer = $locked->user()->lockForUpdate()->first();
                if (!$locked->canRecordManualRefund() || !$buyer?->hasRefundAccount() || (int) $data['amount'] !== (int) $locked->total) {
                    return false;
                }

                app(\App\Services\ManualTransferReceipt::class)->record('refund', $locked->id, (int) $locked->total,
                    $data['refund_reference'], ['bank' => $buyer->refund_bank, 'holder' => $buyer->refund_account_holder, 'number' => $buyer->refund_account_number],
                    'refund_reference', app(\App\Services\SellerBalance::class)->isSandbox());
                if (!Storage::disk('local')->put($path, Crypt::encryptString($file->get()))) {
                    throw new \RuntimeException('Bukti refund gagal disimpan.');
                }
                $locked->update([
                    'refund_status' => 'completed',
                    'refund_completed_at' => now(),
                    'refund_reference' => $data['refund_reference'] ?? null,
                    'refund_proof_path' => $path,
                    'refund_proof_mime' => $file->getMimeType(),
                    'refund_recipient' => json_encode([
                        'bank' => $buyer->refund_bank, 'holder' => $buyer->refund_account_holder,
                        'number' => $buyer->refund_account_number,
                    ]),
                    'refund_confirmed_by' => $request->user()->id,
                    'refund_note' => 'Transfer pengembalian dana dicatat oleh admin.',
                ]);

                app(\App\Services\MarketplaceActivity::class)->audit('order', $locked->id, 'manual-refund-completed',
                    'Transfer manual diverifikasi dengan bukti dan nominal yang sesuai.');
                return true;
            }, 3);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with($saved ? 'success' : 'error', $saved
            ? 'Bukti transfer refund telah dicatat.'
            : 'Pengembalian dana sudah tercatat atau nominalnya perlu diperiksa.');
    }
}
