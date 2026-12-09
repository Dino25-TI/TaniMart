<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerWithdrawal extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'bank_name' => 'encrypted',
        'account_holder' => 'encrypted',
        'account_number' => 'encrypted',
        'is_sandbox' => 'boolean',
        'reviewed_at' => 'datetime',
        'claimed_at' => 'datetime',
    ];

    protected $hidden = ['bank_name', 'account_holder', 'account_number', 'proof_path'];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Menunggu admin', 'processing' => 'Sedang ditransfer', 'completed' => 'Selesai', 'rejected' => 'Ditolak'][$this->status] ?? $this->status;
    }
}
