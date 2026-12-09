<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class RefundAccountController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'buyer_address' => ['required', 'string', 'max:500'],
            'refund_bank' => ['required', 'string', 'max:80'],
            'refund_account_holder' => ['required', 'string', 'max:100'],
            'refund_account_number' => ['required', 'string', 'regex:/^[0-9]{5,32}$/'],
        ]);
        $request->user()->forceFill($data)->save();

        return back()->with('success', 'Data rekening refund tersimpan.');
    }

    public function proof(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || (int) $order->user_id === (int) $request->user()->id, 403);
        abort_unless($order->refund_status === 'completed' && $order->refund_proof_path, 404);
        $bytes = Storage::disk('local')->get($order->refund_proof_path);
        abort_if($bytes === null, 404);

        return response(Crypt::decryptString($bytes), 200, [
            'Content-Type' => $order->refund_proof_mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
