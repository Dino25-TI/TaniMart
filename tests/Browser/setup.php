<?php

$app = require __DIR__ . '/bootstrap.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
if ($kernel->call('migrate', ['--database' => 'sqlite', '--force' => true]) !== 0) {
    throw new RuntimeException('Migrasi browser testing gagal.');
}
foreach (['desktop', 'mobile'] as $project) {
    $accounts = [];
    foreach (['buyer' => 'user', 'seller' => 'seller', 'admin' => 'admin'] as $name => $role) {
        $accounts[$name] = App\Models\User::factory()->create(['name' => ucfirst($name) . ' ' . $project,
            'email' => "$name-$project@browser.tanimart.invalid", 'role' => $role,
            'password' => Illuminate\Support\Facades\Hash::make('BrowserTest123!')]);
    }
    $seller = $accounts['seller'];
    $seller->sellerVerifications()->create(['legal_name' => 'Penjual Tes', 'address' => 'Alamat simulasi',
        'bank_name' => 'Bank Tes', 'account_holder' => 'Penjual Tes', 'account_number' => '0012345678',
        'identity_path' => 'unused-test-document', 'identity_mime' => 'image/png', 'status' => 'approved']);
    App\Models\Product::create(['user_id' => $seller->id, 'name' => 'Benih Cabai Browser ' . $project,
        'slug' => 'benih-cabai-browser-' . $project, 'price' => 500, 'stock' => 20, 'unit' => 'paket',
        'category' => 'Bibit Tanaman', 'description' => 'Produk pengujian browser sementara.', 'status' => 'tersedia']);
    App\Models\SellerWithdrawal::create(['seller_id' => $seller->id, 'request_key' => (string) Illuminate\Support\Str::uuid(),
        'amount' => 100, 'bank_name' => 'Bank Tes', 'account_holder' => 'Penjual Tes', 'account_number' => '0012345678',
        'is_sandbox' => true, 'status' => 'pending']);
    $activity = app(App\Services\MarketplaceActivity::class);
    $activity->notify($accounts['admin']->id, 'browser-admin', 'Pengajuan operasional browser', '/admin/withdrawals');
    $activity->notify($accounts['admin']->id, 'browser-personal', 'Belanja pribadi browser', '/pesanan-saya');
}
echo "Database browser sementara siap.\n";
