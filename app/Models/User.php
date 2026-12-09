<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
    ];

    /**
     * Cek apakah user adalah admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Cek apakah user adalah pembeli/pengguna biasa
     */
    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function canSell(): bool
    {
        return $this->isSeller() || $this->isAdmin();
    }

    public function sellerVerifications()
    {
        return $this->hasMany(SellerVerification::class);
    }

    /**
     * Produk yang dijual oleh pengguna ini
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Pesanan yang dibuat oleh pengguna ini (sebagai pembeli)
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Item pesanan produk yang masuk ke toko pengguna ini (sebagai penjual)
     */
    public function sellerOrderItems()
    {
        return $this->hasMany(OrderItem::class, 'seller_id');
    }

    /**
     * Pesan yang dikirim
     */
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Pesan yang diterima
     */
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    /**
     * Hitung total pesan belum dibaca
     */
    public function unreadMessagesCount(): int
    {
        return $this->receivedMessages()->where('is_read', false)->count();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'buyer_address',
        'refund_bank',
        'refund_account_holder',
        'refund_account_number',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'buyer_address' => 'encrypted',
        'refund_bank' => 'encrypted',
        'refund_account_holder' => 'encrypted',
        'refund_account_number' => 'encrypted',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function hasRefundAccount(): bool
    {
        return filled($this->refund_bank) && filled($this->refund_account_holder) && filled($this->refund_account_number);
    }
}
