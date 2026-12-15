<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Seeder ini hanya untuk lokal dan tes.');
        }

        DB::transaction(function () {
            $categories = [];
            foreach (['Bibit Tanaman', 'Media Tanam', 'Pupuk & Nutrisi', 'Pot & Perlengkapan', 'Hasil Panen & Sayuran', 'Alat Pertanian'] as $name) {
                $categories[$name] = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
            }

            $accounts = [
                ['adminangga@gmail.com', 'Admin Angga', 'admin'],
                ['angga@gmail.com', 'Angga', 'user'],
                ['budi@gmail.com', 'Budi', 'user'],
                ['citra@gmail.com', 'Citra', 'user'],
                ['penjual1@gmail.com', 'Kebun Angga', 'seller'],
                ['penjual2@gmail.com', 'Tunas Lestari', 'seller'],
                ['penjual3@gmail.com', 'Panen Makmur', 'seller'],
            ];
            $users = [];
            foreach ($accounts as $index => [$email, $name, $role]) {
                $user = User::firstOrNew(['email' => $email]);
                $user->forceFill([
                    'name' => $name, 'role' => $role, 'password' => Hash::make('123456'),
                    'phone' => '0800000000' . $index,
                    'buyer_address' => 'Alamat simulasi TaniMart ' . ($index + 1),
                    'refund_bank' => 'Bank Simulasi',
                    'refund_account_holder' => $name,
                    'refund_account_number' => '000000100' . $index,
                ])->save();
                $users[$email] = $user;
            }

            $products = [
                ['penjual1@gmail.com', 'Benih Cabai Merah', 'Bibit Tanaman', 15000, 30, 'paket', 'Bandung', '🌶️'],
                ['penjual1@gmail.com', 'Benih Pakcoy', 'Bibit Tanaman', 12000, 25, 'paket', 'Bandung', '🌱'],
                ['penjual1@gmail.com', 'Kompos Organik', 'Pupuk & Nutrisi', 20000, 20, 'kg', 'Bandung', '🍃'],
                ['penjual2@gmail.com', 'Cocopeat Siap Tanam', 'Media Tanam', 18000, 35, 'paket', 'Malang', '🌿'],
                ['penjual2@gmail.com', 'Pot Tanaman Terracotta', 'Pot & Perlengkapan', 25000, 15, 'pcs', 'Malang', '🪴'],
                ['penjual2@gmail.com', 'Sekop Kebun Mini', 'Alat Pertanian', 22000, 18, 'pcs', 'Malang', '🌱'],
                ['penjual3@gmail.com', 'Tomat Ceri Segar', 'Hasil Panen & Sayuran', 24000, 12, 'kg', 'Bogor', '🍅'],
                ['penjual3@gmail.com', 'Selada Hijau Segar', 'Hasil Panen & Sayuran', 16000, 20, 'paket', 'Bogor', '🥬'],
                ['penjual3@gmail.com', 'Pupuk Organik Cair', 'Pupuk & Nutrisi', 28000, 24, 'botol', 'Bogor', '🌿'],
            ];
            foreach ($products as [$email, $name, $category, $price, $stock, $unit, $location, $icon]) {
                Product::firstOrCreate(['slug' => Str::slug($name)], [
                    'user_id' => $users[$email]->id,
                    'category_id' => $categories[$category],
                    'name' => $name, 'category' => $category, 'price' => $price,
                    'stock' => $stock, 'unit' => $unit, 'location' => $location,
                    'description' => 'Produk contoh untuk pengujian TaniMart. Data toko dan rekening adalah simulasi.',
                    'icon' => $icon, 'status' => 'tersedia',
                ]);
            }
        }, 3);
    }
}
