<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CancellationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminRefundController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\SellerWalletController;
use App\Http\Controllers\RefundAccountController;
use App\Http\Controllers\AdminSellerVerificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\TaniAiHistoryController;
use App\Http\Controllers\MidtransPaymentController;
use App\Http\Controllers\SellerVerificationController;
use App\Http\Middleware\EnsureSeller;

use App\Models\Product;
use App\Http\Controllers\OrderResolutionController;
use App\Http\Controllers\MarketplaceNoticeController;
use App\Http\Controllers\PasswordRecoveryController;

/*
|--------------------------------------------------------------------------
| Web Routes - TaniMart
|--------------------------------------------------------------------------
*/

// ===================================
// AUTENTIKASI
// ===================================

Route::middleware('guest')->group(function () {
    Route::get('/lupa-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordRecoveryController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');

    Route::get('/login', [
        AuthController::class, 'showLoginForm'
    ])->name('login');

    Route::post('/login', [
        AuthController::class, 'login'
    ])->middleware('throttle:login')->name('login.post');

    Route::get('/register', [
        AuthController::class, 'showRegisterForm'
    ])->name('register');

    Route::post('/register', [
        AuthController::class, 'register'
    ])->name('register.post');

});

Route::post('/logout', [
    AuthController::class, 'logout'
])->name('logout')->middleware('auth');


// ===================================
// SHORTCUT RUTE PINTAS
// ===================================

Route::get('/dashboard', function () {

    if (!auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('products.my');

})->name('dashboard');

Route::get('/admin',
    fn() => redirect()->route('admin.dashboard')
);

Route::get('/home', fn() => redirect('/'));

Route::get('/jual',
    fn() => redirect()->route('products.create')
);

Route::get('/kategori', fn() => redirect('/#kategori'));

Route::get('/produk', fn() => redirect('/#produk'));

Route::get('/products', fn() => redirect('/#produk'));

Route::get('/ai',
    fn() => redirect()->route('konsultasi')
);

Route::get('/chat',
    fn() => redirect()->route('chat.index')
);

Route::get('/inbox',
    fn() => redirect()->route('chat.index')
);

Route::get('/pesanan',
    fn() => redirect()->route('pesanan.saya')
);


// ===================================
// HALAMAN ADMIN
// ===================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::get('/dashboard', [
            AdminController::class, 'dashboard'
        ])->name('dashboard');

        Route::post('/users/{user}/toggle-role', [
            AdminController::class, 'toggleRole'
        ])->name('users.toggle-role');

        Route::delete('/users/{user}', [
            AdminController::class, 'deleteUser'
        ])->name('users.delete');

        Route::delete('/products/{product}', [
            ProductController::class, 'destroy'
        ])->name('products.archive');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/users', [AdminController::class, 'dashboard'])->name('users.index');
        Route::get('/products', [AdminController::class, 'dashboard'])->name('products.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
        Route::get('/notifikasi', [MarketplaceNoticeController::class, 'adminIndex'])->name('notices.index');
        Route::post('/notifikasi/{notice}/baca', [MarketplaceNoticeController::class, 'adminRead'])->name('notices.read');
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::get('/withdrawals/{withdrawal}', [AdminWithdrawalController::class, 'show'])->name('withdrawals.show');
        Route::post('/withdrawals/{withdrawal}/review', [AdminWithdrawalController::class, 'review'])->name('withdrawals.review');
        Route::post('/withdrawals/{withdrawal}/claim', [AdminWithdrawalController::class, 'claim'])->name('withdrawals.claim');
        Route::post('/withdrawals/{withdrawal}/release', [AdminWithdrawalController::class, 'release'])->name('withdrawals.release');
        Route::post('/withdrawals/{withdrawal}/reassign', [AdminWithdrawalController::class, 'reassign'])->name('withdrawals.reassign');
        Route::post('/orders/{order}/delivered', [OrderResolutionController::class, 'delivered'])->name('orders.delivered');
        Route::post('/orders/{order}/complaint', [OrderResolutionController::class, 'decide'])->name('orders.complaint.review');
        Route::get('/complaints', function (\Illuminate\Http\Request $request) {
            $complaints = app(\App\Services\AdminQueue::class)->apply(\App\Models\OrderComplaint::with('order.user'), $request, 'complaints')->paginate(20)->withQueryString();
            $owners = \App\Models\User::whereIn('id', $complaints->pluck('reviewed_by')->filter())->pluck('name', 'id');
            return view('admin.complaints', compact('complaints', 'owners'));
        })->name('complaints.index');
        Route::get('/activity', function () {
            $entries = \Illuminate\Support\Facades\DB::table('marketplace_audit_entries as e')
                ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
                ->select('e.*', 'u.name as actor_name')->orderByDesc('e.id')->paginate(30);
            return view('admin.activity', compact('entries'));
        })->name('activity.index');
        Route::get('/follow-up', function () {
            $queues = [];
            foreach (app(\App\Services\MarketplaceFollowup::class)->queries() as $kind => $query) {
                $queues[$kind] = $query->paginate(10, ['*'], $kind . '_page')->withQueryString();
            }
            return view('admin.follow-up', compact('queues'));
        })->name('follow-up.index');
        Route::get('/transfer-records', function () {
            $receipts = \Illuminate\Support\Facades\DB::table('manual_transfer_receipts')->orderByDesc('id')->paginate(20);
            return response()->view('admin.transfer-records', compact('receipts'))->header('Cache-Control', 'private, no-store');
        })->name('transfer-records.index');
        Route::post('/orders/{order}/refund/complete', [AdminRefundController::class, 'complete'])->name('refunds.complete');

        Route::get('/seller-verifications', [AdminSellerVerificationController::class, 'index'])->name('sellers.index');
        Route::get('/seller-verifications/{verification}', [AdminSellerVerificationController::class, 'show'])->name('sellers.show');
        Route::get('/seller-verifications/{verification}/document', [AdminSellerVerificationController::class, 'document'])->name('sellers.document');
        Route::post('/seller-verifications/{verification}/review', [AdminSellerVerificationController::class, 'review'])->name('sellers.review');

    });


// ===================================
// FITUR PENGGUNA LOGIN
// ===================================

Route::middleware('auth')->group(function () {

    Route::get('/verifikasi-penjual', [SellerVerificationController::class, 'show'])->name('seller.verification.show');
    Route::get('/notifikasi', [MarketplaceNoticeController::class, 'index'])->name('notices.index');
    Route::post('/notifikasi/{notice}/baca', [MarketplaceNoticeController::class, 'read'])->name('notices.read');
    Route::get('/pesanan/{order}/penyelesaian', [OrderResolutionController::class, 'show'])->name('orders.resolution');
    Route::post('/pesanan/{order}/komplain', [OrderResolutionController::class, 'complain'])->name('orders.complain');
    Route::post('/pesanan/{order}/komplain/tanggapan', [OrderResolutionController::class, 'respond'])->name('orders.complaint.respond');
    Route::post('/pesanan/{order}/retur', [OrderResolutionController::class, 'returnShipment'])->name('orders.return.ship');
    Route::post('/pesanan/{order}/retur/terima', [OrderResolutionController::class, 'receiveReturn'])->name('orders.return.receive');
    Route::get('/pesanan/{order}/bukti/{kind}', [OrderResolutionController::class, 'proof'])->name('orders.resolution.proof');
    Route::get('/saldo-penjual', [SellerWalletController::class, 'index'])->middleware(EnsureSeller::class)->name('seller.wallet');
    Route::post('/saldo-penjual/pencairan', [SellerWalletController::class, 'store'])->middleware(EnsureSeller::class)->name('seller.withdrawals.store');
    Route::get('/pencairan/{withdrawal}/bukti', [AdminWithdrawalController::class, 'proof'])->name('withdrawals.proof');
    Route::put('/profil/rekening-refund', [RefundAccountController::class, 'update'])->name('refund.account.update');
    Route::get('/pesanan/{order}/bukti-refund', [RefundAccountController::class, 'proof'])->name('refund.proof');
    Route::post('/verifikasi-penjual', [SellerVerificationController::class, 'store'])
        ->middleware('throttle:5,1')->name('seller.verification.store');

    // ===================================
    // KELOLA PRODUK
    // ===================================

    Route::get('/jual-produk', [
        ProductController::class, 'create'
    ])->middleware(EnsureSeller::class)->name('products.create');

    Route::post('/jual-produk', [
        ProductController::class, 'store'
    ])->middleware(EnsureSeller::class)->name('products.store');

    Route::get('/produk-saya', [
        ProductController::class, 'myProducts'
    ])->name('products.my');

    Route::get('/produk-saya/{product}/edit', [
        ProductController::class, 'edit'
    ])->name('products.edit');

    Route::put('/produk-saya/{product}', [
        ProductController::class, 'update'
    ])->name('products.update');

    Route::delete('/produk-saya/{product}', [
        ProductController::class, 'destroy'
    ])->name('products.destroy');

    Route::post('/produk-saya/{product}/toggle-status', [
        ProductController::class, 'toggleStatus'
    ])->name('products.toggle-status');


    // ===================================
    // CHAT ANTAR PENGGUNA
    // ===================================

    Route::get('/pesan', [
        ChatController::class, 'index'
    ])->name('chat.index');

    Route::post('/pesan/{user}', [
        ChatController::class, 'store'
    ])->name('chat.store');


    // ===================================
    // PROFIL PENGGUNA - REDESIGN STITCH
    // ===================================

    Route::get('/profil', [
        ProfileController::class, 'show'
    ])->name('profil');

    Route::post('/profil', [
        ProfileController::class, 'update'
    ])->name('profil.update');

    Route::post('/profil/password', [
        ProfileController::class, 'updatePassword'
    ])->middleware('throttle:5,1')
      ->name('profil.password.update');

    Route::post('/profil/foto', [
        ProfileController::class, 'updateAvatar'
    ])->name('profil.avatar.update');

    Route::delete('/profil/foto', [
        ProfileController::class, 'removeAvatar'
    ])->name('profil.avatar.remove');


    // ===================================
    // PESANAN PEMBELI
    // ===================================

    Route::get('/pesanan-saya', [
        OrderController::class, 'myOrders'
    ])->name('pesanan.saya');

    Route::get('/riwayat-pesanan',
        fn() => redirect()->route('pesanan.saya')
    )->name('pesanan.riwayat');

    Route::get('/pesanan/{order}/invoice', [
        OrderController::class, 'invoice'
    ])->name('pesanan.invoice');


    // ===================================
    // PEMBAYARAN MIDTRANS
    // ===================================

    /*
     * Tombol Bayar pada Pesanan Saya menggunakan
     * route pesanan.pay yang sudah ada.
     *
     * Sekarang diarahkan ke Midtrans, bukan lagi
     * pembayaran simulasi OrderController@pay.
     */

    Route::post('/pesanan/{order}/bayar', [
        MidtransPaymentController::class, 'legacyPay'
    ])->name('pesanan.pay');

    /*
     * Halaman pembayaran per nomor pesanan.
     */

    Route::get('/pesanan/{order}/midtrans', [
        MidtransPaymentController::class, 'show'
    ])->name('midtrans.show');

    /*
     * Menyiapkan token pembayaran Snap.
     */

    Route::post('/pesanan/{order}/midtrans/prepare', [
        MidtransPaymentController::class, 'prepare'
    ])->name('midtrans.prepare');

    /*
     * Memeriksa status pembayaran ke API Midtrans.
     */

    Route::post('/pesanan/{order}/midtrans/check', [
        MidtransPaymentController::class, 'check'
    ])->name('midtrans.check');


    // ===================================
    // AKSI PEMBELI
    // ===================================

    Route::post('/pesanan/{order}/batal', [
        CancellationController::class, 'requestCancel'
    ])->name('pesanan.cancel');

    Route::post('/pesanan/{order}/batal/keputusan', [
        CancellationController::class, 'review'
    ])->name('pesanan.cancel.review');

    Route::post('/pesanan/{order}/terima', [
        OrderController::class, 'confirmReceived'
    ])->name('pesanan.confirm');

    Route::post('/pesanan/item/{item}/nilai', [
        OrderController::class, 'submitReview'
    ])->name('pesanan.review');


    // ===================================
    // AKSI PENJUAL
    // ===================================

    Route::get('/pesanan-masuk', [
        OrderController::class, 'sellerOrders'
    ])->name('pesanan.penjual');

    Route::post('/pesanan/{order}/mulai-proses', [
        OrderController::class, 'startProcessing'
    ])->name('orders.start-processing');

    Route::post('/pesanan/{order}/kirim', [
        OrderController::class, 'shipOrder'
    ])->name('pesanan.ship');


    // ===================================
    // CHECKOUT DATABASE
    // ===================================

    Route::get('/checkout', [
        CheckoutController::class, 'index'
    ])->name('checkout');

    Route::post('/checkout', [
        CheckoutController::class, 'store'
    ])->name('checkout.store');

});


// ===================================
// FITUR BARU: AUTOCOMPLETE PRODUK
// ===================================

Route::get('/pencarian/saran', function (Request $request) {

    $input = $request->query('q', '');

    $keyword = is_string($input)
        ? trim($input)
        : '';

    $keyword = \Illuminate\Support\Str::limit(
        $keyword,
        60,
        ''
    );

    // Tidak melakukan query jika kurang dari 2 karakter.
    if (mb_strlen($keyword) < 2) {
        return response()->json([
            'suggestions' => []
        ]);
    }

    // Filter dari beranda yang masih aktif.
    $categoryInput = $request->query('kategori', '');

    $category = is_string($categoryInput)
        ? trim($categoryInput)
        : '';

    $stockInput = $request->query('stok', '');

    $stock = is_string($stockInput) &&
        in_array($stockInput, ['tersedia', 'habis'], true)
            ? $stockInput
            : '';

    // Hanya produk aktif dan belum diarsipkan.
    $query = Product::query()
        ->notArchived()
        ->select([
            'id',
            'name',
            'slug',
            'category',
            'price',
            'stock',
            'image',
            'icon'
        ])
        ->where('status', 'tersedia')
        ->where(function ($sub) use ($keyword) {

            $sub->where('name', 'like', "%{$keyword}%")
                ->orWhere('category', 'like', "%{$keyword}%")
                ->orWhere('description', 'like', "%{$keyword}%")
                ->orWhere('location', 'like', "%{$keyword}%");

        });

    if ($category !== '') {
        $query->where('category', $category);
    }

    if ($stock === 'tersedia') {
        $query->where('stock', '>', 0);

    } elseif ($stock === 'habis') {
        $query->where('stock', '<=', 0);
    }

    /*
     * Prioritaskan:
     * 1. Nama yang diawali kata kunci
     * 2. Produk dengan stok tersedia
     * 3. Urutan nama
     */

    $products = $query
        ->orderByRaw(
            'CASE WHEN name LIKE ? THEN 0 ELSE 1 END',
            [$keyword . '%']
        )
        ->orderByRaw(
            'CASE WHEN stock > 0 THEN 0 ELSE 1 END'
        )
        ->orderBy('name')
        ->limit(6)
        ->get();

    // Kirim data ringkas untuk dropdown navbar.
    return response()->json([
        'suggestions' => $products
            ->map(function (Product $product) {

                return [
                    'name' => $product->name,
                    'category' => $product->category,
                    'price' => 'Rp' . number_format(
                        $product->price,
                        0,
                        ',',
                        '.'
                    ),
                    'stock' => (int) $product->stock,
                    'image' => $product->image
                        ? asset($product->image)
                        : null,
                    'icon' => $product->icon ?: '🌱',
                    'url' => route(
                        'products.show',
                        $product->slug
                    ),
                ];

            })
            ->values(),
    ]);

})->middleware('throttle:120,1')
  ->name('products.suggestions');


// ===================================
// BERANDA / PASAR
// ===================================

Route::get('/', function (Request $request) {

    $input = $request->query('q', '');

    $q = is_string($input)
        ? trim($input)
        : '';

    $q = \Illuminate\Support\Str::limit($q, 100, '');

    $catInput = $request->query('kategori', '');

    $kategori = is_string($catInput)
        ? trim($catInput)
        : '';

    $sortInput = $request->query('sort', 'terbaru');

    $sort = is_string($sortInput) &&
        in_array(
            $sortInput,
            ['terbaru', 'termurah', 'termahal'],
            true
        )
        ? $sortInput
        : 'terbaru';

    $stockInput = $request->query('stok', '');

    $stok = is_string($stockInput) &&
        in_array(
            $stockInput,
            ['tersedia', 'habis'],
            true
        )
        ? $stockInput
        : '';

    // Produk aktif tetap tampil meski stoknya nol.
    $query = Product::with('user')
        ->withAvg('reviews', 'rating')
        ->withCount('reviews')
        ->notArchived()
        ->where('status', 'tersedia');

    // FILTER KATEGORI
    if ($kategori !== '') {
        $query->where('category', $kategori);
    }

    // SEARCH
    if ($q !== '') {
        $query->where(function ($sub) use ($q) {

            $sub->where('name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")
                ->orWhere('category', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%");

        });
    }

    // FILTER STOK
    if ($stok === 'tersedia') {
        $query->where('stock', '>', 0);

    } elseif ($stok === 'habis') {
        $query->where('stock', '<=', 0);
    }

    // SORTING
    if ($sort === 'termurah') {
        $query->orderBy('price', 'asc')
            ->orderBy('id', 'desc');

    } elseif ($sort === 'termahal') {
        $query->orderBy('price', 'desc')
            ->orderBy('id', 'desc');

    } else {
        $query->latest();
    }

    $products = $query->get();

    // KATEGORI DATABASE
    $availableCategories = Product::notArchived()
        ->where(
            'status',
            'tersedia'
        )
        ->whereNotNull('category')
        ->where('category', '!=', '')
        ->distinct()
        ->orderBy('category')
        ->pluck('category');

    // REKOMENDASI SAAT HASIL KOSONG
    $recommended = collect();

    if (
        $products->isEmpty() &&
        ($q !== '' || $kategori !== '' || $stok !== '')
    ) {

        $recommended = Product::with('user')
            ->notArchived()
            ->where('status', 'tersedia')
            ->where('stock', '>', 0)
            ->latest()
            ->take(4)
            ->get();

    }

    return view('welcome', compact(
        'products',
        'kategori',
        'q',
        'sort',
        'stok',
        'recommended',
        'availableCategories'
    ));

});


// ===================================
// HALAMAN DETAIL PRODUK
// ===================================

Route::get('/produk/{product:slug}', function (Product $product) {

    $product->load(['user', 'reviews.order.user']);

    $related = Product::with('user')
        ->notArchived()
        ->where('category', $product->category)
        ->where('id', '!=', $product->id)
        ->where('status', 'tersedia')
        ->limit(4)
        ->get();

    return view(
        'products.show',
        compact('product', 'related')
    );

})->name('products.show');


// ===================================
// HALAMAN TOKO PENJUAL PUBLIK
// ===================================

Route::get('/toko/{user}', [
    ProductController::class, 'storeFront'
])->name('toko.show');


// ===================================
// KERANJANG BELANJA
// ===================================

Route::middleware('auth')->group(function () {

    Route::get('/keranjang', [
        CartController::class, 'index'
    ])->name('cart.index');

    Route::post('/keranjang/tambah/{produk}', [
        CartController::class, 'add'
    ])->name('cart.add');

    Route::post('/keranjang/ubah/{produk}', [
        CartController::class, 'update'
    ])->name('cart.update');

    Route::post('/keranjang/hapus/{produk}', [
        CartController::class, 'remove'
    ])->name('cart.remove');

});


// ===================================
// HALAMAN PESANAN BERHASIL
// ===================================

Route::get('/pesanan-berhasil', function () {

    $pesanan = session()->get('pesanan_terakhir');

    if (!$pesanan) {
        return redirect('/');
    }

    return view(
        'pesanan-berhasil',
        compact('pesanan')
    );

});


// ===================================
// TANIAI - KONSULTASI DAN RIWAYAT
// ===================================

// Halaman konsultasi dan riwayat per akun.
Route::get('/konsultasi', [
    TaniAiHistoryController::class, 'index'
])->name('konsultasi');

// Kirim pertanyaan ke Gemini atau AI lokal.
Route::get('/konsultasi/lampiran/{message}', [TaniAiHistoryController::class, 'attachment'])
    ->middleware('auth')->name('konsultasi.lampiran');

Route::post('/konsultasi', [
    TaniAiHistoryController::class, 'tanya'
])->middleware('throttle:25,1')
  ->name('konsultasi.tanya');

// Memulai percakapan baru tanpa menghapus riwayat.
Route::post('/konsultasi/reset', [
    TaniAiHistoryController::class, 'reset'
])->name('konsultasi.reset');

// Hapus riwayat milik pengguna.
Route::delete('/konsultasi/riwayat/{conversation}', [
    TaniAiHistoryController::class, 'destroyConversation'
])->middleware('auth')
  ->name('konsultasi.riwayat.hapus');


// ===================================
// MIDTRANS WEBHOOK
// ===================================

/*
 * Notifikasi dari server Midtrans.
 *
 * Tidak memerlukan login pengguna.
 * Dikecualikan dari CSRF karena request
 * berasal dari server Midtrans.
 *
 * Keaslian notifikasi dan status transaksi
 * WAJIB diverifikasi di MidtransPaymentController.
 */

Route::post('/midtrans/webhook', [
    MidtransPaymentController::class, 'webhook'
])
->withoutMiddleware(
    \App\Http\Middleware\VerifyCsrfToken::class
)
->name('midtrans.webhook');
