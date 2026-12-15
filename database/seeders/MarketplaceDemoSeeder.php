<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Data demo hanya untuk lingkungan lokal atau tes.');
        }

        $accounts = [
            'pembeli-ari' => ['Ari Pembeli Demo', 'user'],
            'pembeli-nina' => ['Nina Pembeli Demo', 'user'],
            'kebun-raya' => ['Kebun Raya Demo', 'seller'],
            'tunas-lestari' => ['Tunas Lestari Demo', 'seller'],
        ];
        $products = [
            ['kebun-raya', 'Benih Pakcoy Demo', 'Bibit Tanaman', 12000, 24, 'paket', 'Bandung', 'Benih pakcoy untuk kebun rumahan.'],
            ['kebun-raya', 'Kompos Daun Demo', 'Pupuk & Nutrisi', 19000, 17, 'kg', 'Bandung', 'Kompos daun untuk campuran media tanam.'],
            ['kebun-raya', 'Tomat Ceri Demo', 'Hasil Panen & Sayuran', 24000, 10, 'kg', 'Bandung', 'Tomat ceri segar untuk kebutuhan sehari-hari.'],
            ['tunas-lestari', 'Cocopeat Demo', 'Media Tanam', 16000, 30, 'paket', 'Malang', 'Serbuk sabut kelapa untuk media tanam.'],
            ['tunas-lestari', 'Pot Semai Demo', 'Pot & Perlengkapan', 8500, 40, 'pcs', 'Malang', 'Pot kecil untuk penyemaian bibit.'],
            ['tunas-lestari', 'Sekop Mini Demo', 'Alat Pertanian', 22000, 12, 'pcs', 'Malang', 'Sekop tangan untuk tanaman dalam pot.'],
        ];

        DB::transaction(function () use ($accounts, $products) {
            $users = [];
            foreach ($accounts as $key => [$name, $role]) {
                $email = $key . '@demo.tanimart.invalid';
                $user = User::where('email', $email)->first();

                if (!$user) {
                    $user = User::create([
                        'email' => $email,
                        'name' => $name,
                        'role' => $role,
                        'password' => Hash::make(Str::random(32)),
                    ]);
                }

                if ($user->name !== $name || $user->role !== $role) {
                    throw new RuntimeException("Akun demo berbenturan dengan akun yang sudah ada: $email.");
                }
                $users[$key] = $user;
            }

            foreach ($products as [$owner, $name, $category, $price, $stock, $unit, $location, $description]) {
                $slug = 'demo-' . Str::slug($name);
                $seller = $users[$owner];
                $product = Product::firstOrCreate(['slug' => $slug], [
                    'user_id' => $seller->id,
                    'name' => $name,
                    'category' => $category,
                    'price' => $price,
                    'stock' => $stock,
                    'unit' => $unit,
                    'location' => $location,
                    'description' => $description,
                    'status' => 'tersedia',
                ]);

                if ((int) $product->user_id !== (int) $seller->id) {
                    throw new RuntimeException("Produk demo berbenturan dengan produk yang sudah ada: $slug.");
                }
            }
        }, 3);
    }
}
