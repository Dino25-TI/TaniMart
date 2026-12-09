<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualTransferReceipt
{
    public function record(string $subject, int $id, int $amount, string $reference, array $recipient, string $field, bool $sandbox): void
    {
        $normalized = mb_strtoupper(preg_replace('/\s+/u', '', trim($reference)));
        try {
            DB::table('manual_transfer_receipts')->insert([
                'subject' => $subject, 'subject_id' => $id, 'actor_id' => auth()->id(), 'amount' => $amount,
                'reference' => trim($reference), 'reference_hash' => hash('sha256', $normalized),
                'recipient' => Crypt::encryptString(json_encode($recipient)),
                'is_sandbox' => $sandbox, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages([$field => 'Referensi transfer atau penyelesaian ini sudah tercatat. Periksa kembali mutasi bank.']);
            }
            throw $e;
        }
    }
}
