<div class="refund-fields">
    <h3>Data pengembalian dana</h3>
    <p>Gunakan rekening milikmu untuk menerima refund transfer bank.</p>
    <label>Alamat lengkap
        <textarea name="buyer_address" maxlength="500" rows="3" required>{{ $refundUser?->buyer_address }}</textarea>
    </label>
    <label>Nama bank<input name="refund_bank" maxlength="80" value="{{ $refundUser?->refund_bank }}" required></label>
    <label>Nama pemilik rekening<input name="refund_account_holder" maxlength="100" value="{{ $refundUser?->refund_account_holder }}" required></label>
    <label>Nomor rekening<input name="refund_account_number" inputmode="numeric" pattern="[0-9]{5,32}" maxlength="32" autocomplete="off" value="{{ $refundUser?->refund_account_number }}" required></label>
</div>
<style>
    .refund-fields { display: grid; gap: 12px; margin: 20px 0; text-align: left; }
    .refund-fields h3, .refund-fields p { margin: 0; }
    .refund-fields label { display: grid; gap: 6px; font-weight: 600; }
    .refund-fields input, .refund-fields textarea { width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #dce5de; border-radius: 10px; font: inherit; background: white; color: #183124; }
</style>
