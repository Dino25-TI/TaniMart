<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SellerVerificationController extends Controller
{
    public function show(Request $request)
    {
        $verification = $request->user()->sellerVerifications()->latest('id')->first();

        $accountChange = $request->user()->isSeller() && ($request->boolean('ubah_rekening')
            || ($verification?->is_account_change && $verification->status === 'rejected'));
        return view('seller.verification', compact('verification', 'accountChange'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:100'],
            'seller_address' => ['required', 'string', 'max:500'],
            'bank_name' => ['required', 'string', 'max:80'],
            'account_holder' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{5,32}$/'],
            'identity_document' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:3072', new \App\Rules\SafeUpload()],
            'account_change' => ['nullable', 'boolean'],
        ]);

        $document = $request->file('identity_document');
        $data['address'] = $data['seller_address'];
        $accountChange = $request->boolean('account_change');
        $data['is_account_change'] = $accountChange;
        unset($data['identity_document'], $data['seller_address'], $data['account_change']);
        $path = 'seller-verifications/' . Str::uuid() . '.enc';
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use ($request, $data, $document, $disk, $path, $accountChange) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if ($user->isAdmin() || $user->sellerVerifications()->where('status', 'pending')->exists()
                    || ($user->sellerVerifications()->where('status', 'approved')->exists() && !($user->isSeller() && $accountChange))) {
                    throw ValidationException::withMessages(['identity_document' => 'Akun sudah terverifikasi atau pengajuan masih ditinjau.']);
                }

                if (!$disk->put($path, Crypt::encryptString($document->get()))) {
                    throw ValidationException::withMessages(['identity_document' => 'Dokumen gagal disimpan. Coba unggah kembali.']);
                }

                $verification = $user->sellerVerifications()->create($data + [
                    'identity_path' => $path,
                    'identity_mime' => $document->getMimeType(),
                ]);
                foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                    app(\App\Services\MarketplaceActivity::class)->notify($adminId, "verification-{$verification->id}-new",
                        $accountChange ? 'Pengajuan perubahan rekening penjual.' : 'Pengajuan verifikasi penjual baru.',
                        "/admin/seller-verifications/{$verification->id}");
                }
            }, 3);
        } catch (Throwable $e) {
            $disk->delete($path);
            throw $e;
        }

        return redirect()->route('seller.verification.show')->with('success', 'Pengajuan dikirim dan menunggu peninjauan admin.');
    }
}
