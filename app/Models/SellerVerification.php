<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerVerification extends Model
{
    protected $fillable = [
        'legal_name', 'address', 'bank_name', 'account_holder', 'account_number',
        'identity_path', 'identity_mime', 'status', 'reviewed_by', 'review_note', 'reviewed_at',
        'is_account_change',
    ];

    protected $casts = [
        'legal_name' => 'encrypted',
        'address' => 'encrypted',
        'bank_name' => 'encrypted',
        'account_holder' => 'encrypted',
        'account_number' => 'encrypted',
        'reviewed_at' => 'datetime',
    ];

    protected $hidden = [
        'legal_name', 'address', 'bank_name', 'account_holder',
        'account_number', 'identity_path', 'identity_mime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
