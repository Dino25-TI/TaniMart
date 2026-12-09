<?php

namespace App\Http\Controllers;

use App\Models\SellerWithdrawal;
use App\Models\User;
use App\Services\SellerBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SellerWalletController extends Controller
{
    public function index(Request $request, SellerBalance $service)
    {
        $seller = $request->user();
        app(\App\Services\MarketplaceActivity::class)->reconcileSeller($seller);
        $balance = $service->forSeller($seller);
        $account = $seller->sellerVerifications()->where('status', 'approved')->latest('id')->first();
        $pendingAccountChange = $seller->sellerVerifications()->where('status', 'pending')->where('is_account_change', true)->exists();
        $withdrawals = SellerWithdrawal::where('seller_id', $seller->id)
            ->where('is_sandbox', $service->isSandbox())->latest('id')->paginate(15);
        $requestKey = (string) Str::uuid();
        $sandbox = $service->isSandbox();
        $entries = DB::table('seller_balance_entries')->where('seller_id', $seller->id)
            ->where('is_sandbox', $sandbox)->latest('id')->paginate(20, ['*'], 'entries_page');

        return response()->view('seller.wallet', compact('balance', 'account', 'pendingAccountChange', 'withdrawals', 'requestKey', 'sandbox', 'entries'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, SellerBalance $service)
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'request_key' => ['required', 'uuid']]);

        DB::transaction(function () use ($request, $service, $data) {
            $seller = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($seller->canSell(), 403);
            $existing = SellerWithdrawal::where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless((int) $existing->seller_id === (int) $seller->id, 403);
                return;
            }
            $account = $seller->sellerVerifications()->where('status', 'approved')->latest('id')->first();
            $balance = $service->forSeller($seller);
            if (!$account || $balance['shortfall'] > 0 || $balance['available'] < $data['amount']) {
                throw ValidationException::withMessages(['amount' => 'Rekening harus disetujui admin dan nominal tidak boleh melebihi saldo tersedia.']);
            }
            $withdrawal = SellerWithdrawal::create($data + [
                'seller_id' => $seller->id, 'bank_name' => $account->bank_name,
                'account_holder' => $account->account_holder, 'account_number' => $account->account_number,
                'is_sandbox' => $service->isSandbox(),
            ]);
            app(\App\Services\MarketplaceActivity::class)->audit('withdrawal', $withdrawal->id, 'requested');
            foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                app(\App\Services\MarketplaceActivity::class)->notify($adminId, "withdrawal-{$withdrawal->id}-new",
                    "Pengajuan pencairan baru #{$withdrawal->id}.", '/admin/withdrawals');
            }
        }, 3);
        app(\App\Services\MarketplaceActivity::class)->reconcileSeller($request->user());

        return redirect()->route('seller.wallet')->with('success', 'Pengajuan pencairan tercatat.');
    }
}
