<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\TaniAiConversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil beserta statistik asli.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        $products = Product::query()
            ->where('user_id', $user->id);

        $orders = Order::query()
            ->where('user_id', $user->id);

        return view('auth.profil', [
            'user' => $user,

            // Produk yang dibuat pengguna.
            'totalProducts' => (clone $products)
                ->count(),

            // Produk aktif dan tidak diarsipkan.
            'activeProducts' => (clone $products)
                ->where('status', 'tersedia')
                ->where('is_archived', false)
                ->count(),

            // Jumlah seluruh pesanan pembeli.
            'totalOrders' => (clone $orders)
                ->count(),

            /*
             * PERBAIKAN UTAMA:
             * Kolom pada database orders adalah "status".
             * Bukan "shopee_status".
             */
            'ongoingOrders' => (clone $orders)
                ->whereIn('status', [
                    'belum_bayar',
                    'dikemas',
                    'diproses',
                    'dikirim',
                ])
                ->count(),

            'completedOrders' => (clone $orders)
                ->where('status', 'selesai')
                ->count(),

            // Riwayat konsultasi TaniAI pengguna.
            'totalAiSessions' => TaniAiConversation::query()
                ->where('user_id', $user->id)
                ->count(),
        ]);
    }

    /**
     * Simpan informasi pribadi pengguna.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'bio' => [
                'nullable',
                'string',
                'max:160',
            ],

            'location' => [
                'nullable',
                'string',
                'max:150',
            ],
        ]);

        $user = $request->user();

        $user->name = trim($validated['name']);

        $user->phone =
            $validated['phone'] ?? null;

        $user->bio =
            $validated['bio'] ?? null;

        $user->location =
            $validated['location'] ?? null;

        $user->save();

        return redirect()
            ->route('profil')
            ->with(
                'success',
                'Informasi profil berhasil disimpan.'
            );
    }

    /**
     * Ganti password dengan verifikasi password lama.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validateWithBag(
            'passwordForm',
            [
                'current_password' => [
                    'required',
                    'current_password',
                ],

                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'current_password.current_password' =>
                    'Password saat ini tidak sesuai.',
            ]
        );

        $user = $request->user();

        $user->password = Hash::make(
            $validated['password']
        );

        $user->save();

        return redirect()
            ->route('profil')
            ->with(
                'success',
                'Password berhasil diperbarui.'
            );
    }

    /**
     * Upload foto profil pengguna.
     */
    public function updateAvatar(Request $request)
    {
        $validated = $request->validate([
            'avatar' => [
                'required',
                'image',
                'mimes:jpeg,png,webp',
                'max:2048',
                new \App\Rules\SafeUpload(),
            ],
        ]);

        $directory = public_path(
            'uploads/profile-photos'
        );

        File::ensureDirectoryExists($directory);

        $file = $validated['avatar'];

        $filename = $request->user()->id
            . '-'
            . Str::uuid()
            . '.'
            . $file->extension();

        $file->move(
            $directory,
            $filename
        );

        $user = $request->user();

        $oldPath = $user->avatar_path;

        $user->avatar_path =
            'uploads/profile-photos/' . $filename;

        $user->save();

        $this->removeOwnedAvatarFile($oldPath);

        return redirect()
            ->route('profil')
            ->with(
                'success',
                'Foto profil berhasil diperbarui.'
            );
    }

    /**
     * Hapus foto profil.
     */
    public function removeAvatar(Request $request)
    {
        $user = $request->user();

        $oldPath = $user->avatar_path;

        $user->avatar_path = null;

        $user->save();

        $this->removeOwnedAvatarFile($oldPath);

        return redirect()
            ->route('profil')
            ->with(
                'success',
                'Foto profil berhasil dihapus.'
            );
    }

    /**
     * Hapus file avatar lama milik pengguna.
     */
    private function removeOwnedAvatarFile(?string $path): void
    {
        if (
            !$path ||
            !str_starts_with(
                $path,
                'uploads/profile-photos/'
            )
        ) {
            return;
        }

        $filename = basename($path);

        if (
            $filename === '.' ||
            $filename === '..'
        ) {
            return;
        }

        $fullPath = public_path(
            'uploads/profile-photos/' . $filename
        );

        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}
