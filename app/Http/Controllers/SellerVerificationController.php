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

        return view('seller.verification', compact('verification'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:100'],
            'seller_address' => ['required', 'string', 'max:500'],
            'bank_name' => ['required', 'string', 'max:80'],
            'account_holder' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{5,32}$/'],
            'identity_document' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
        ]);

        $document = $request->file('identity_document');
        $data['address'] = $data['seller_address'];
        unset($data['identity_document'], $data['seller_address']);
        $path = 'seller-verifications/' . Str::uuid() . '.enc';
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use ($request, $data, $document, $disk, $path) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if ($user->canSell() || $user->sellerVerifications()->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages(['identity_document' => 'Akun sudah terverifikasi atau pengajuan masih ditinjau.']);
                }

                if (!$disk->put($path, Crypt::encryptString($document->get()))) {
                    throw ValidationException::withMessages(['identity_document' => 'Dokumen gagal disimpan. Coba unggah kembali.']);
                }

                $user->sellerVerifications()->create($data + [
                    'identity_path' => $path,
                    'identity_mime' => $document->getMimeType(),
                ]);
            }, 3);
        } catch (Throwable $e) {
            $disk->delete($path);
            throw $e;
        }

        return redirect()->route('seller.verification.show')->with('success', 'Pengajuan dikirim dan menunggu peninjauan admin.');
    }
}
