<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Dashboard utama admin
     */
    public function dashboard(Request $request)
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

        // Ringkasan pesanan terbaru, daftar lengkap tetap tersedia di halaman Pesanan.
        $recentQuery = Order::with(['user', 'items.seller'])->withCount('items');
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        if ($search !== '') {
            $recentQuery->where(function ($query) use ($search) {
                $query->where('order_number', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn ($buyer) => $buyer->where('name', 'like', '%' . $search . '%'));
            });
        }
        if (in_array($statusFilter, ['belum_bayar', 'dikemas', 'diproses', 'dikirim', 'selesai', 'dibatalkan'], true)) {
            $recentQuery->where('status', $statusFilter);
        }
        $recentOrders = $recentQuery
            ->latest()
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $totalOrders = Order::count();
        $recordedPayments = (int) Order::whereNotNull('paid_at')
            ->whereNotIn('status', ['dibatalkan', 'batal'])
            ->sum('total');
        $pendingOrders = Order::whereIn('status', ['belum_bayar', 'pending', 'dikemas', 'diproses'])
            ->count();

        $days = in_array((int) $request->query('days', 30), [7, 30, 90], true) ? (int) $request->query('days', 30) : 30;
        $chartStart = now()->subDays($days - 1)->startOfDay();
        $dailyPayments = Order::whereNotNull('paid_at')->whereNotIn('status', ['dibatalkan', 'batal'])
            ->whereBetween('paid_at', [$chartStart, now()])->selectRaw('DATE(paid_at) as day, SUM(total) as amount')->groupByRaw('DATE(paid_at)')->pluck('amount', 'day');
        $chart = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $chartStart->copy()->addDays($i);
            $chart[] = ['date' => $date->format('d M'), 'amount' => (int) ($dailyPayments[$date->format('Y-m-d')] ?? 0)];
        }
        $statusCounts = Order::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');
        $distribution = [
            ['label' => 'Selesai', 'color' => '#064633', 'count' => (int) ($statusCounts['selesai'] ?? 0)],
            ['label' => 'Dikirim', 'color' => '#34755b', 'count' => (int) ($statusCounts['dikirim'] ?? 0)],
            ['label' => 'Diproses', 'color' => '#99cfaf', 'count' => (int) ($statusCounts['dikemas'] ?? 0) + (int) ($statusCounts['diproses'] ?? 0)],
            ['label' => 'Menunggu pembayaran', 'color' => '#f3bd53', 'count' => (int) ($statusCounts['belum_bayar'] ?? 0) + (int) ($statusCounts['pending'] ?? 0)],
            ['label' => 'Dibatalkan', 'color' => '#b92b32', 'count' => (int) ($statusCounts['dibatalkan'] ?? 0) + (int) ($statusCounts['batal'] ?? 0)],
        ];
        $knownCount = array_sum(array_column($distribution, 'count'));
        if ($totalOrders > $knownCount) {
            $distribution[] = ['label' => 'Lainnya', 'color' => '#94a3a0', 'count' => $totalOrders - $knownCount];
        }
        $latestActivity = DB::table('marketplace_audit_entries as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->select('e.*', 'u.name as actor_name')->orderByDesc('e.id')->limit(6)->get();
        $buyerCount = User::where('role', 'user')->count();
        $sellerCount = User::where('role', 'seller')->count();
        $ordersToday = Order::whereDate('created_at', today())->count();
        $taskCounts = app(\App\Services\AdminTaskCounts::class)->forAdmin(auth()->id());
        $managementSection = $request->routeIs('admin.users.index') ? 'users' : ($request->routeIs('admin.products.index') ? 'products' : null);
        return view($managementSection ? 'admin.management' : 'admin.dashboard', compact(
            'users',
            'totalUsers',
            'totalAdmins',
            'products',
            'recentOrders',
            'totalOrders',
            'recordedPayments',
            'pendingOrders', 'chart', 'days', 'distribution', 'latestActivity', 'search', 'statusFilter',
            'buyerCount', 'sellerCount', 'ordersToday', 'managementSection', 'taskCounts'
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

        $role = DB::transaction(function () use ($user): ?string {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->isAdmin() && \App\Models\SellerWithdrawal::where('claimed_by', $locked->id)->where('status', 'processing')->exists()) {
                return null;
            }
            $role = 'admin';
            if ($locked->isAdmin()) {
                $role = $locked->sellerVerifications()->where('status', 'approved')->exists() ? 'seller' : 'user';
            }
            $locked->update(['role' => $role]);

            return $role;
        }, 3);

        if ($role === null) {
            return back()->with('error', 'Admin masih menangani pencairan. Selesaikan atau alihkan pengajuan terlebih dahulu.');
        }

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

            if (\App\Models\SellerWithdrawal::where('claimed_by', $locked->id)->where('status', 'processing')->exists()) {
                return false;
            }

            if ($locked->products()->exists() || $locked->orders()->exists() || $locked->sellerOrderItems()->exists()
                || $locked->sellerVerifications()->exists()
                || \App\Models\SellerWithdrawal::where('seller_id', $locked->id)->exists()) {
                return false;
            }

            return (bool) $locked->delete();
        }, 3);

        if (!$deleted) {
            return back()->with('error', 'Akun masih terhubung ke produk, riwayat pesanan, verifikasi, atau pencairan aktif.');
        }

        return back()->with('success', "Pengguna {$user->name} berhasil dihapus dari sistem.");
    }
}

