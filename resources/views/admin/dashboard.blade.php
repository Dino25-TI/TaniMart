@extends('admin.layout')

@section('content')
        <section id="ringkasan" aria-labelledby="admin-title">
            <h1 id="admin-title">Ringkasan</h1>

            @if(session('success'))
                <p class="notice notice-success" role="status">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="notice notice-error" role="alert">{{ session('error') }}</p>
            @endif

            <dl class="metrics">
                <div>
                    <dt>Pengguna terdaftar</dt>
                    <dd>{{ $totalUsers }}</dd>
                    <small>{{ $totalAdmins }} administrator</small>
                </div>
                <div>
                    <dt>Produk di katalog</dt>
                    <dd>{{ $products->total() }}</dd>
                </div>
                <div>
                    <dt>Total pesanan</dt>
                    <dd>{{ $totalOrders }}</dd>
                    <small>{{ $pendingOrders }} menunggu pembayaran atau pengiriman</small>
                </div>
                <div>
                    <dt>Pembayaran tercatat</dt>
                    <dd class="metric-currency">Rp {{ number_format($recordedPayments, 0, ',', '.') }}</dd>
                    <small>Di luar pesanan yang dibatalkan</small>
                </div>
            </dl>
        </section>

        <section class="panel" id="pengguna" aria-labelledby="users-title">
            <div class="panel-heading">
                <h2 id="users-title">Pengguna</h2>
                <span>{{ $users->total() }} akun</span>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pengguna">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Terdaftar</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    <strong>{{ $user->name }}</strong>
                                    @if($user->id === auth()->id())
                                        <small>Akun Anda</small>
                                    @endif
                                </td>
                                <td>
                                    {{ $user->email }}
                                    @if($user->phone)
                                        <small>{{ $user->phone }}</small>
                                    @endif
                                </td>
                                <td><span class="badge {{ $user->isAdmin() ? 'badge-admin' : '' }}">{{ ['admin' => 'Admin', 'seller' => 'Penjual'][$user->role] ?? 'Pengguna' }}</span></td>
                                <td class="nowrap">{{ $user->created_at?->format('d/m/Y') ?? '–' }}</td>
                                <td>
                                    @if($user->id !== auth()->id())
                                        <div class="row-actions">
                                            <form action="{{ route('admin.users.toggle-role', $user) }}" method="POST" data-confirm="Ubah peran akun ini?">
                                                @csrf
                                                <button type="submit" class="action">{{ $user->isAdmin() ? 'Cabut akses admin' : 'Jadikan admin' }}</button>
                                            </form>
                                            <form action="{{ route('admin.users.delete', $user) }}" method="POST" data-confirm="Hapus akun ini secara permanen?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action action-danger">Hapus</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="muted">–</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.pagination', ['list' => $users, 'label' => 'Pengguna'])
        </section>

        <section class="panel" id="produk" aria-labelledby="products-title">
            <div class="panel-heading">
                <div>
                    <h2 id="products-title">Produk</h2>
                    <span>{{ $products->total() }} produk di katalog</span>
                </div>
                <a class="action action-primary" href="{{ route('products.create') }}">Tambah produk</a>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar produk">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Penjual</th>
                            <th scope="col">Harga</th>
                            <th scope="col">Stok</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td><strong>{{ $product->name }}</strong><small>{{ $product->category }}</small></td>
                                <td>{{ $product->user?->name ?? '–' }}</td>
                                <td class="nowrap">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="nowrap">{{ $product->stock }} {{ $product->unit }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a class="action" href="{{ route('products.edit', $product) }}">Edit</a>
                                        <form action="{{ route('admin.products.archive', $product) }}" method="POST" data-confirm="Arsipkan produk ini dan hapus dari katalog?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="action action-danger" type="submit">Arsipkan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada produk di katalog.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.pagination', ['list' => $products, 'label' => 'Produk'])
        </section>

        <section class="panel" id="pesanan" aria-labelledby="orders-title">
            <div class="panel-heading">
                <div>
                    <h2 id="orders-title">Pesanan terbaru</h2>
                    <span>{{ $recentOrders->count() }} dari {{ $totalOrders }} pesanan</span>
                </div>
                <a class="action" href="{{ route('admin.orders.index') }}">Lihat semua pesanan</a>
            </div>
            @include('admin.orders.table', ['orders' => $recentOrders])
        </section>
@endsection
