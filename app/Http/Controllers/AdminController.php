<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Dashboard utama admin
     */
    public function dashboard()
    {
        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'admin')->count();
        $users = User::latest()->orderByDesc('id')
            ->paginate(12, ['*'], 'users_page')
            ->withQueryString()
            ->fragment('pengguna');

        $products = Product::with('user')
            ->notArchived()
            ->latest()
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'products_page')
            ->withQueryString()
            ->fragment('produk');

        // Ambil pesanan nyata dari database (terbaru 15) + ringkasan transaksi
        $recentOrders = Order::withCount('items')
            ->latest()
            ->orderByDesc('id')
            ->take(15)
            ->get();

        $totalOrders = Order::count();
        $recordedPayments = (int) Order::whereNotNull('paid_at')
            ->whereNotIn('status', ['dibatalkan', 'batal'])
            ->sum('total');
        $pendingOrders = Order::whereIn('status', ['belum_bayar', 'pending', 'dikemas', 'diproses'])
            ->count();

        return view('admin.dashboard', compact(
            'users',
            'totalUsers',
            'totalAdmins',
            'products',
            'recentOrders',
            'totalOrders',
            'recordedPayments',
            'pendingOrders'
        ));
    }

    /**
     * Ubah peran (role) pengguna (User <-> Admin)
     */
    public function toggleRole(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        $role = DB::transaction(function () use ($user): string {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $role = 'admin';
            if ($locked->isAdmin()) {
                $role = $locked->sellerVerifications()->where('status', 'approved')->exists() ? 'seller' : 'user';
            }
            $locked->update(['role' => $role]);

            return $role;
        }, 3);

        return back()->with('success', "Peran untuk {$user->name} berhasil diubah menjadi {$role}.");
    }

    /**
     * Hapus pengguna
     */
    public function deleteUser(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $deleted = DB::transaction(function () use ($user): bool {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->products()->exists() || $locked->orders()->exists() || $locked->sellerOrderItems()->exists()
                || $locked->sellerVerifications()->exists()) {
                return false;
            }

            return (bool) $locked->delete();
        }, 3);

        if (!$deleted) {
            return back()->with('error', 'Akun masih terhubung ke produk, riwayat pesanan, atau pengajuan verifikasi.');
        }

        return back()->with('success', "Pengguna {$user->name} berhasil dihapus dari sistem.");
    }
}

