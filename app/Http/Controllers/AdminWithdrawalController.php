<?php

namespace App\Http\Controllers;

use App\Models\SellerWithdrawal;
use App\Models\User;
use App\Services\SellerBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminWithdrawalController extends Controller
{
    public function claim(Request $request, SellerWithdrawal $withdrawal, SellerBalance $service)
    {
        $saved = DB::transaction(function () use ($request, $withdrawal, $service) {
            $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->isAdmin(), 403);
            User::whereKey($withdrawal->seller_id)->lockForUpdate()->firstOrFail();
            $locked = SellerWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending' || $locked->is_sandbox !== $service->isSandbox()) {
                return false;
            }
            $locked->update(['status' => 'processing', 'claimed_by' => $request->user()->id, 'claimed_at' => now()]);
            app(\App\Services\MarketplaceActivity::class)->notify($locked->seller_id, "withdrawal-{$locked->id}-processing",
                "Pencairan #{$locked->id} sedang ditangani admin.", '/saldo-penjual');
            app(\App\Services\MarketplaceActivity::class)->audit('withdrawal', $locked->id, 'claimed');
            return true;
        }, 3);
        return back()->with($saved ? 'success' : 'error', $saved ? 'Pengajuan ditugaskan kepada Anda.' : 'Pengajuan sudah ditangani admin lain.');
    }

    public function reassign(Request $request, SellerWithdrawal $withdrawal, SellerBalance $service)
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:500'],
            'not_transferred' => ['required', 'accepted']]);
        $saved = DB::transaction(function () use ($request, $withdrawal, $service, $data) {
            $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->isAdmin(), 403);
            User::whereKey($withdrawal->seller_id)->lockForUpdate()->firstOrFail();
            $locked = SellerWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            $previous = User::find($locked->claimed_by);
            if ($locked->status !== 'processing' || (int) $locked->claimed_by === (int) $actor->id
                || $locked->is_sandbox !== $service->isSandbox()
                || ($previous?->isAdmin() && $locked->claimed_at?->gt(now()->subHours(config('marketplace.reassignment_hours'))))) {
                return false;
            }
            $previousId = $locked->claimed_by;
            $locked->update(['claimed_by' => $actor->id, 'claimed_at' => now(), 'review_note' => $data['review_note']]);
            app(\App\Services\MarketplaceActivity::class)->audit('withdrawal', $locked->id, 'reassigned-from-' . $previousId, $data['review_note']);
            return true;
        }, 3);
        return back()->with($saved ? 'success' : 'error', $saved ? 'Penanganan pencairan dialihkan kepada Anda.' : 'Pengajuan belum memenuhi syarat pengalihan.');
    }

    public function release(Request $request, SellerWithdrawal $withdrawal)
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:500'], 'not_transferred' => ['required', 'accepted']]);
        $saved = DB::transaction(function () use ($request, $withdrawal, $data) {
            User::whereKey($withdrawal->seller_id)->lockForUpdate()->firstOrFail();
            $locked = SellerWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'processing' || (int) $locked->claimed_by !== (int) $request->user()->id) {
                return false;
            }
            $locked->update(['status' => 'pending', 'claimed_by' => null, 'claimed_at' => null, 'review_note' => $data['review_note']]);
            app(\App\Services\MarketplaceActivity::class)->audit('withdrawal', $locked->id, 'released-with-no-transfer', $data['review_note']);
            return true;
        }, 3);
        return back()->with($saved ? 'success' : 'error', $saved ? 'Pengajuan dilepas untuk ditinjau kembali.' : 'Pengajuan tidak dapat dilepas.');
    }

    public function index(Request $request)
    {
        $withdrawals = app(\App\Services\AdminQueue::class)->apply(SellerWithdrawal::with('seller'), $request, 'withdrawals')
            ->paginate(15)->withQueryString();
        $owners = User::whereIn('id', $withdrawals->pluck('claimed_by')->filter())->pluck('name', 'id');
        return response()->view('admin.withdrawals', compact('withdrawals', 'owners'))->header('Cache-Control', 'private, no-store');
    }

    public function show(SellerWithdrawal $withdrawal)
    {
        $withdrawal->load('seller');
        return response()->view('admin.withdrawal-show', compact('withdrawal'))->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, SellerWithdrawal $withdrawal, SellerBalance $service)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:completed,rejected'],
            'reference' => ['nullable', 'required_if:decision,completed', 'string', 'max:100'],
            'review_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
            'proof' => ['nullable', 'required_if:decision,completed', 'image', 'mimes:jpeg,png', 'max:3072', new \App\Rules\SafeUpload()],
            'amount' => ['nullable', 'required_if:decision,completed', 'integer', 'min:1'],
            'recipient_confirmed' => ['exclude_unless:decision,completed', 'required', 'accepted'],
            'not_transferred' => ['exclude_unless:decision,rejected', 'required', 'accepted'],
        ], [
            'recipient_confirmed.required' => 'Centang konfirmasi bahwa rekening tujuan dan nominal sudah sesuai dengan bukti transfer.',
            'recipient_confirmed.accepted' => 'Konfirmasi rekening tujuan dan nominal terlebih dahulu.',
            'not_transferred.required' => 'Untuk menolak pengajuan, konfirmasikan bahwa dana belum ditransfer.',
            'not_transferred.accepted' => 'Pastikan dana belum ditransfer sebelum menolak pengajuan.',
            'reference.required_if' => 'Isi nomor referensi transfer untuk mencatat transfer selesai.',
            'proof.required_if' => 'Unggah bukti transfer untuk mencatat transfer selesai.',
            'amount.required_if' => 'Isi nominal yang benar-benar ditransfer.',
            'review_note.required_if' => 'Isi alasan penolakan pengajuan.',
        ]);
        $path = 'withdrawal-proofs/' . Str::uuid() . '.enc';
        try {
            $saved = DB::transaction(function () use ($request, $withdrawal, $service, $data, $path) {
                $seller = User::whereKey($withdrawal->seller_id)->lockForUpdate()->firstOrFail();
                $locked = SellerWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'processing' || (int) $locked->claimed_by !== (int) $request->user()->id
                    || $locked->is_sandbox !== $service->isSandbox()) {
                    return false;
                }
                $attributes = ['status' => $data['decision'], 'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null];
                if ($data['decision'] === 'completed') {
                    if ($service->forSeller($seller)['shortfall'] > 0 || (int) $data['amount'] !== $locked->amount) {
                        return false;
                    }
                    app(\App\Services\ManualTransferReceipt::class)->record('withdrawal', $locked->id, $locked->amount,
                        $data['reference'], ['bank' => $locked->bank_name, 'holder' => $locked->account_holder, 'number' => $locked->account_number],
                        'reference', $locked->is_sandbox);
                    $file = $request->file('proof');
                    if (!Storage::disk('local')->put($path, Crypt::encryptString($file->get()))) {
                        throw new \RuntimeException('Bukti pencairan gagal disimpan.');
                    }
                    $attributes += ['reference' => $data['reference'], 'proof_path' => $path, 'proof_mime' => $file->getMimeType()];
                }
                $locked->update($attributes);
                app(\App\Services\MarketplaceActivity::class)->audit('withdrawal', $locked->id, $data['decision'], $data['review_note'] ?? null);
                app(\App\Services\MarketplaceActivity::class)->notify($locked->seller_id,
                    "withdrawal-{$locked->id}-{$locked->status}", "Pencairan #{$locked->id}: {$locked->status_label}", '/saldo-penjual');
                return true;
            }, 3);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($saved) {
            app(\App\Services\MarketplaceActivity::class)->reconcileSeller(User::findOrFail($withdrawal->seller_id));
        }
        return back()->with($saved ? 'success' : 'error', $saved ? 'Keputusan pencairan tersimpan.' : 'Status atau saldo berubah. Periksa kembali pengajuan.');
    }

    public function proof(Request $request, SellerWithdrawal $withdrawal)
    {
        abort_unless($request->user()->isAdmin() || (int) $withdrawal->seller_id === (int) $request->user()->id, 403);
        abort_unless($withdrawal->status === 'completed' && $withdrawal->proof_path, 404);
        $bytes = Storage::disk('local')->get($withdrawal->proof_path);
        abort_if($bytes === null, 404);
        return response(Crypt::decryptString($bytes), 200, ['Content-Type' => $withdrawal->proof_mime,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
