<?php

namespace App\Http\Controllers;

use App\Models\SellerVerification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminSellerVerificationController extends Controller
{
    public function index(Request $request)
    {
        $verifications = app(\App\Services\AdminQueue::class)->apply(SellerVerification::with(['user:id,name,email', 'reviewer:id,name']), $request, 'verifications')
            ->paginate(15)->withQueryString();

        return view('admin.sellers.index', compact('verifications'));
    }

    public function show(SellerVerification $verification)
    {
        $verification->load(['user:id,name,email,role', 'reviewer:id,name']);

        return response()->view('admin.sellers.show', compact('verification'), 200, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function document(SellerVerification $verification)
    {
        $document = Storage::disk('local')->get($verification->identity_path);
        abort_if($document === null, 404);

        return response(Crypt::decryptString($document), 200, [
            'Content-Type' => $verification->identity_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function review(Request $request, SellerVerification $verification)
    {
        $decision = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:500'],
        ]);

        $saved = DB::transaction(function () use ($request, $verification, $decision) {
            $user = User::whereKey($verification->user_id)->lockForUpdate()->firstOrFail();
            $locked = SellerVerification::whereKey($verification->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending' || $user->isAdmin()) {
                return false;
            }

            $locked->update($decision + [
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($decision['status'] === 'approved') {
                $user->update(['role' => 'seller']);
            }
            app(\App\Services\MarketplaceActivity::class)->notify($user->id, "verification-{$locked->id}-{$locked->status}",
                'Verifikasi penjual: ' . ($locked->status === 'approved' ? 'disetujui' : 'ditolak'), '/verifikasi-penjual');
            app(\App\Services\MarketplaceActivity::class)->audit('seller-verification', $locked->id, $locked->status, $decision['review_note'] ?? null);

            return true;
        }, 3);

        return back()->with($saved ? 'success' : 'error', $saved
            ? 'Keputusan verifikasi tersimpan.'
            : 'Pengajuan atau peran akun sudah berubah. Muat ulang halaman untuk memeriksa status.');
    }
}
