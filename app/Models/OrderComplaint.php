<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderComplaint extends Model
{
    public const OPEN = ['pending', 'return_required', 'return_shipped'];

    protected $guarded = ['id'];
    protected $hidden = ['evidence_path'];
    protected $casts = ['return_received_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Menunggu keputusan admin', 'return_required' => 'Menunggu barang dikembalikan',
            'return_shipped' => 'Retur sedang dikirim', 'refunded' => 'Disetujui untuk refund',
            'rejected' => 'Komplain ditolak'][$this->status] ?? $this->status;
    }
}
