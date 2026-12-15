<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminQueue
{
    public function definition(string $type): array
    {
        return match ($type) {
            'withdrawals' => ['statuses' => ['pending' => 'Menunggu admin', 'processing' => 'Sedang diproses', 'completed' => 'Selesai', 'rejected' => 'Ditolak'], 'active' => ['pending', 'processing'], 'status' => 'status', 'owner' => 'claimed_by', 'relation' => 'seller', 'ownerLabel' => 'Penanggung jawab', 'placeholder' => 'ID pengajuan, nama atau email penjual'],
            'refunds' => ['statuses' => ['pending' => 'Menunggu refund', 'processing' => 'Sedang diproses', 'manual_review' => 'Tinjauan admin', 'completed' => 'Selesai'], 'active' => ['pending', 'processing', 'manual_review'], 'status' => 'refund_status', 'owner' => 'refund_confirmed_by', 'relation' => 'user', 'ownerLabel' => 'Admin konfirmasi', 'placeholder' => 'Nomor pesanan, nama atau email pembeli'],
            'verifications' => ['statuses' => ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'], 'active' => ['pending'], 'status' => 'status', 'owner' => 'reviewed_by', 'relation' => 'user', 'ownerLabel' => 'Admin peninjau', 'placeholder' => 'ID pengajuan, nama atau email akun'],
            'complaints' => ['statuses' => ['pending' => 'Menunggu keputusan', 'return_required' => 'Menunggu retur', 'return_shipped' => 'Retur dikirim', 'refunded' => 'Disetujui untuk refund', 'rejected' => 'Ditolak'], 'active' => ['pending', 'return_required', 'return_shipped'], 'status' => 'status', 'owner' => 'reviewed_by', 'relation' => 'order.user', 'ownerLabel' => 'Admin peninjau', 'placeholder' => 'Nomor pesanan, nama atau email pembeli'],
        };
    }

    public function apply(Builder $query, Request $request, string $type): Builder
    {
        $definition = $this->definition($type);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_merge(['open', 'all'], array_keys($definition['statuses'])))],
            'owner' => ['nullable', 'regex:/^(mine|unassigned|[1-9][0-9]*)$/D'],
            'age' => ['nullable', Rule::in(['overdue', 'today'])],
            'sort' => ['nullable', Rule::in(['oldest', 'newest'])],
        ]);
        $status = $filters['status'] ?? ($type === 'refunds' ? 'open' : '');
        if ($status === 'open') $query->whereIn($definition['status'], $definition['active']);
        elseif ($status !== '' && $status !== 'all') $query->where($definition['status'], $status);
        $owner = $filters['owner'] ?? '';
        if ($owner === 'unassigned') $query->whereNull($definition['owner']);
        elseif ($owner !== '') $query->where($definition['owner'], $owner === 'mine' ? $request->user()->id : (int) $owner);
        $term = trim($filters['search'] ?? '');
        if ($term !== '') {
            $query->where(function (Builder $search) use ($term, $type, $definition) {
                $search->whereHas($definition['relation'], fn (Builder $person) => $person->where(function (Builder $names) use ($term) {
                    $names->where('name', 'like', '%' . $term . '%')->orWhere('email', 'like', '%' . $term . '%');
                }));
                if ($type === 'refunds') $search->orWhere('order_number', 'like', '%' . $term . '%');
                elseif ($type === 'complaints') $search->orWhereHas('order', fn (Builder $order) => $order->where('order_number', 'like', '%' . $term . '%'));
                if (ctype_digit(ltrim($term, '#'))) $search->orWhere($search->getModel()->getQualifiedKeyName(), (int) ltrim($term, '#'));
            });
        }
        if (($filters['age'] ?? '') === 'overdue') {
            $query->whereIn($definition['status'], $definition['active'])->where('created_at', '<=', now()->subHours(config('marketplace.review_reminder_hours', 48)));
        } elseif (($filters['age'] ?? '') === 'today') $query->whereDate('created_at', today());
        // Antrean terbuka tampil lebih dahulu; dalam tiap kelompok, yang paling lama menjadi prioritas.
        $placeholders = implode(',', array_fill(0, count($definition['active']), '?'));
        return $query->orderByRaw("CASE WHEN {$definition['status']} IN ($placeholders) THEN 0 ELSE 1 END", $definition['active'])
            ->orderBy('created_at', ($filters['sort'] ?? '') === 'newest' ? 'desc' : 'asc')
            ->orderBy('id', ($filters['sort'] ?? '') === 'newest' ? 'desc' : 'asc');
    }

    public function admins()
    {
        return User::where('role', 'admin')->orderBy('name')->get(['id', 'name']);
    }
}
