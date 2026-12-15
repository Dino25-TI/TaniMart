<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\Product;
use App\Services\MarketplaceActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrderResolutionController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $order->load('complaint');
        $responses = $order->complaint ? DB::table('order_complaint_responses as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.seller_id')->where('r.complaint_id', $order->complaint->id)
            ->select('r.*', 'u.name as seller_name')->orderBy('r.id')->get() : collect();
        return response()->view('pesanan.resolution', compact('order', 'responses'))->header('Cache-Control', 'private, no-store');
    }

    public function complain(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['required', 'image', 'mimes:jpeg,png', 'max:3072', new \App\Rules\SafeUpload()]]);
        $path = 'complaints/' . Str::uuid() . '.enc';
        try {
            DB::transaction(function () use ($request, $order, $data, $path) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status === 'dikirim' && !$locked->complaint()->exists(), 422, 'Komplain hanya dapat diajukan sekali sebelum pesanan selesai.');
                $file = $request->file('evidence');
                if (!Storage::disk('local')->put($path, Crypt::encryptString($file->get()))) {
                    throw new \RuntimeException('Bukti komplain gagal disimpan');
                }
                $locked->complaint()->create(['reason' => $data['reason'], 'evidence_path' => $path, 'evidence_mime' => $file->getMimeType()]);
                $this->notifyParticipants($locked, 'complaint-opened', 'Komplain baru perlu ditinjau.');
                app(MarketplaceActivity::class)->audit('order', $locked->id, 'complaint-opened');
            }, 3);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        return back()->with('success', 'Komplain dikirim. Penyelesaian pesanan ditahan.');
    }

    public function respond(Request $request, Order $order)
    {
        $data = $request->validate(['response' => ['required', 'string', 'min:5', 'max:2000']]);
        DB::transaction(function () use ($request, $order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->items()->where('seller_id', $request->user()->id)->exists(), 403);
            $complaint = $locked->complaint()->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'dikirim' && in_array($complaint->status, OrderComplaint::OPEN, true), 422);
            $existing = DB::table('order_complaint_responses')->where('complaint_id', $complaint->id)
                ->where('seller_id', $request->user()->id)->exists();
            if ($existing) {
                throw \Illuminate\Validation\ValidationException::withMessages(['response' => 'Tanggapan Anda sudah tersimpan.']);
            }
            DB::table('order_complaint_responses')->insert(['complaint_id' => $complaint->id,
                'seller_id' => $request->user()->id, 'response' => $data['response'], 'created_at' => now(), 'updated_at' => now()]);
            $this->notifyParticipants($locked, 'seller-response-' . $request->user()->id, 'Penjual memberi tanggapan komplain.');
            app(MarketplaceActivity::class)->audit('order', $locked->id, 'complaint-seller-response', $data['response']);
        }, 3);
        return back()->with('success', 'Tanggapan tersimpan untuk ditinjau pembeli dan admin.');
    }

    public function decide(Request $request, Order $order)
    {
        $data = $request->validate(['decision' => ['required', 'in:rejected,return_required,refund'],
            'review_note' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($order, $request, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $complaint = $locked->complaint()->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'dikirim' && in_array($complaint->status, OrderComplaint::OPEN, true), 422);
            abort_unless($complaint->status === 'pending' || $data['decision'] === 'refund', 422);
            $status = $data['decision'] === 'refund' ? 'refunded' : $data['decision'];
            $complaint->update(['status' => $status, 'review_note' => $data['review_note'], 'reviewed_by' => $request->user()->id]);
            if ($status === 'refunded') {
                // No return has been received, so stock stays unchanged.
                $locked->update(['status' => 'dibatalkan', 'refund_status' => $locked->paid_at ? 'pending' : null]);
            } elseif ($status === 'rejected' && $locked->delivered_at) {
                // Give the buyer a fresh acceptance window after resolution.
                $locked->update(['delivered_at' => now()]);
            }
            $this->notifyParticipants($locked, 'complaint-' . $status, 'Keputusan komplain: ' . $complaint->status_label);
            app(MarketplaceActivity::class)->audit('order', $locked->id, 'complaint-' . $status, $data['review_note']);
        }, 3);
        return back()->with('success', 'Keputusan komplain tersimpan.');
    }

    public function returnShipment(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        $data = $request->validate(['return_tracking' => ['required', 'string', 'max:100']]);
        DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $complaint = $locked->complaint()->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'dikirim' && $complaint->status === 'return_required', 422);
            $complaint->update($data + ['status' => 'return_shipped']);
            $this->notifyParticipants($locked, 'return-shipped', 'Pembeli sudah mengirim barang retur.');
        }, 3);
        return back()->with('success', 'Resi retur tersimpan.');
    }

    public function receiveReturn(Request $request, Order $order)
    {
        DB::transaction(function () use ($order, $request) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $sellerIds = $locked->items()->pluck('seller_id')->unique();
            abort_unless($sellerIds->count() === 1 && (int) $sellerIds->first() === (int) $request->user()->id, 403);
            $complaint = $locked->complaint()->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'dikirim' && $complaint->status === 'return_shipped', 422);
            if ($locked->inventory_deducted) {
                foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                    abort_unless($item->product_id && $item->quantity > 0, 422);
                    Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail()->increment('stock', $item->quantity);
                }
            }
            $complaint->update(['status' => 'refunded', 'return_received_at' => now()]);
            $locked->update(['status' => 'dibatalkan', 'inventory_deducted' => false, 'refund_status' => $locked->paid_at ? 'pending' : null]);
            $this->notifyParticipants($locked, 'return-received', 'Barang retur diterima. Pengembalian dana masuk antrean.');
            app(MarketplaceActivity::class)->audit('order', $locked->id, 'return-received');
        }, 3);
        return back()->with('success', 'Retur diterima dan stok dipulihkan.');
    }

    public function delivered(Request $request, Order $order)
    {
        $request->validate(['proof' => ['required', 'image', 'mimes:jpeg,png', 'max:3072', new \App\Rules\SafeUpload()]]);
        $path = 'delivery-proofs/' . Str::uuid() . '.enc';
        try {
            DB::transaction(function () use ($request, $order, $path) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status === 'dikirim' && !$locked->delivered_at, 422);
                $file = $request->file('proof');
                if (!Storage::disk('local')->put($path, Crypt::encryptString($file->get()))) {
                    throw new \RuntimeException('Bukti pengiriman gagal disimpan');
                }
                $locked->update(['delivered_at' => now(), 'delivery_proof_path' => $path,
                    'delivery_proof_mime' => $file->getMimeType(), 'delivery_confirmed_by' => $request->user()->id]);
                $this->notifyParticipants($locked, 'delivery-confirmed', 'Admin mencatat bukti barang tiba. Masa komplain dua hari dimulai.');
                app(MarketplaceActivity::class)->audit('order', $locked->id, 'delivery-confirmed');
            }, 3);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        return back()->with('success', 'Bukti penerimaan tercatat. Sistem memeriksa penyelesaian setelah dua hari.');
    }

    public function proof(Request $request, Order $order, string $kind)
    {
        $this->authorizeOrder($request, $order);
        abort_unless(in_array($kind, ['complaint', 'delivery'], true), 404);
        $record = $kind === 'complaint' ? $order->complaint : $order;
        $path = $kind === 'complaint' ? $record?->evidence_path : $order->delivery_proof_path;
        $mime = $kind === 'complaint' ? $record?->evidence_mime : $order->delivery_proof_mime;
        abort_unless($path, 404);
        $bytes = Storage::disk('local')->get($path);
        abort_if($bytes === null, 404);
        return response(Crypt::decryptString($bytes), 200, ['Content-Type' => $mime,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($request->user()->isAdmin() || (int) $order->user_id === (int) $request->user()->id
            || $order->items()->where('seller_id', $request->user()->id)->exists(), 403);
    }

    private function notifyParticipants(Order $order, string $key, string $message): void
    {
        $users = $order->items()->whereNotNull('seller_id')->pluck('seller_id')->push($order->user_id);
        $users = $users->filter()->unique();
        foreach ($users as $id) {
            app(MarketplaceActivity::class)->notify($id, "order-{$order->id}-$key", $message, "/pesanan/{$order->id}/penyelesaian");
        }
        foreach (\App\Models\User::where('role', 'admin')->pluck('id') as $id) {
            app(MarketplaceActivity::class)->notify($id, "order-{$order->id}-$key", $message, "/pesanan/{$order->id}/penyelesaian", 'admin');
        }
    }
}
