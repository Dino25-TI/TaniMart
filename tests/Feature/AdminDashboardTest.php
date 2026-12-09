<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('The pdo_sqlite extension is required.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
    }

    public function test_admin_navigation_pagination_and_recorded_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();
        User::factory()->count(12)->create();

        foreach ([
            ['belum_bayar', null, 5000],
            ['dikemas', now(), 1000],
            ['dibatalkan', now(), 3000],
        ] as [$status, $paidAt, $total]) {
            Order::create([
                'user_id' => $buyer->id,
                'order_number' => 'TM-' . $status,
                'customer_name' => 'Pembeli Tes',
                'customer_phone' => '08000000',
                'customer_address' => 'Alamat Tes',
                'total' => $total,
                'status' => $status,
                'paid_at' => $paidAt,
            ]);
        }

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($buyer)->get(route('admin.dashboard'))->assertRedirect('/');
        $this->get(route('admin.dashboard'))->assertSessionHas('error');
        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['users_page' => 2]));
        $response->assertOk()->assertSee('Navigasi admin')->assertSee('Buka marketplace')
            ->assertSee('Pembayaran tercatat')->assertSee('Rp 1.000')
            ->assertViewHas('recordedPayments', 1000)
            ->assertViewHas('users', static fn ($users) => $users->total() === 14 && $users->count() === 2);
    }

    public function test_account_changes_require_admin_and_protect_accounts_linked_to_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create();
        $target = User::factory()->create();
        $this->productFor($seller);

        $this->actingAs($seller)->post(route('admin.users.toggle-role', $target))->assertRedirect('/');
        $this->delete(route('admin.users.delete', $target))->assertRedirect('/');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'user']);

        $this->actingAs($admin)->post(route('admin.users.toggle-role', $admin))->assertSessionHas('error');
        $this->delete(route('admin.users.delete', $admin))->assertSessionHas('error');
        $this->post(route('admin.users.toggle-role', $target))->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'admin']);
        $this->delete(route('admin.users.delete', $seller))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $seller->id]);
        $this->delete(route('admin.users.delete', $target))->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_archiving_a_product_from_admin_returns_to_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create();
        $product = $this->productFor($seller);
        $route = route('admin.products.archive', $product);

        $this->actingAs($seller)->delete($route)->assertRedirect('/');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_archived' => false]);
        $this->actingAs($admin)->delete($route)->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_archived' => true]);
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('products', static fn ($products) => $products->total() === 0);
    }

    public function test_admin_can_find_orders_older_than_the_dashboard_limit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();
        $oldOrder = $this->orderFor($buyer, 'TM-LAMA01', 'batal');
        $this->orderFor($buyer, 'TM-LAMA02', 'dikemas');
        foreach (range(1, 15) as $index) {
            $this->orderFor($buyer, "TM-BARU$index", 'dikemas');
        }

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->actingAs($buyer)->get(route('admin.orders.index'))->assertRedirect('/');
        $this->get(route('admin.orders.show', $oldOrder))->assertRedirect('/');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Lihat semua pesanan')->assertDontSee($oldOrder->order_number);
        $this->get(route('admin.orders.index', ['status' => 'dikemas']))->assertOk()
            ->assertViewHas('orders', static fn ($orders) =>
                $orders->total() === 16 && $orders->count() === 15
                && str_contains($orders->nextPageUrl(), 'status=dikemas'));
        $this->get(route('admin.orders.index', ['q' => 'tm-lama', 'status' => 'dibatalkan']))
            ->assertOk()->assertSee($oldOrder->order_number)->assertDontSee('TM-LAMA02');
    }

    public function test_admin_order_detail_shows_payment_tracking_and_cancellation_without_snap_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['name' => 'Penjual Tes']);
        $order = $this->orderFor($buyer, 'TM-DETAIL01', 'dibatalkan');
        $order->update(['refund_status' => 'pending', 'tracking_number' => 'RESI-TEST']);
        $order->cancellationApprovals()->create(['seller_id' => $seller->id, 'status' => 'approved']);
        $order->items()->create([
            'seller_id' => $seller->id,
            'product_name' => 'Benih Cabai',
            'quantity' => 1,
            'price' => 500,
            'subtotal' => 500,
        ]);
        DB::table('midtrans_payments')->insert([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'gross_amount' => 500,
            'transaction_status' => 'settlement',
            'gateway_transaction_id' => 'GATEWAY-TEST',
            'snap_token' => 'token-private-fixture',
        ]);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee($order->order_number)->assertSee('RESI-TEST')->assertSee('Benih Cabai')
            ->assertSee('Penjual Tes')->assertSee('Disetujui')->assertSee('GATEWAY-TEST')
            ->assertSee('settlement')->assertSee('Perlu diproses')
            ->assertSee(route('pesanan.invoice', $order))->assertDontSee('token-private-fixture');
    }

    public function test_dashboard_charts_filters_and_management_pages_use_real_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['name' => 'Pembeli Grafik']);
        $new = $this->orderFor($buyer, 'TM-GRAFIK-BARU', 'selesai');
        $new->update(['paid_at' => now()->subDay(), 'total' => 2000]);
        $old = $this->orderFor($buyer, 'TM-GRAFIK-LAMA', 'selesai');
        $old->update(['paid_at' => now()->subDays(40), 'total' => 3000]);
        $cancelled = $this->orderFor($buyer, 'TM-GRAFIK-BATAL', 'dibatalkan');
        $cancelled->update(['paid_at' => now(), 'total' => 9000]);
        $this->actingAs($admin)->get(route('admin.dashboard', ['days' => 7, 'search' => 'TM-GRAFIK-BARU', 'status' => 'selesai']))
            ->assertOk()->assertSee('Ringkasan Transaksi')->assertSee('Status Pesanan')->assertSee('Perlu Tindakan')
            ->assertViewHas('chart', fn ($chart) => count($chart) === 7 && array_sum(array_column($chart, 'amount')) === 2000)
            ->assertViewHas('recentOrders', fn ($orders) => $orders->count() === 1 && $orders->first()->id === $new->id)
            ->assertViewHas('distribution', fn ($distribution) => array_sum(array_column($distribution, 'count')) === 3);
        $this->get(route('admin.dashboard', ['days' => 90]))->assertOk()
            ->assertViewHas('chart', fn ($chart) => count($chart) === 90 && array_sum(array_column($chart, 'amount')) === 5000);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Daftar pengguna')->assertDontSee('Ringkasan Transaksi');
        $this->get(route('admin.products.index'))->assertOk()->assertSee('Daftar produk')->assertDontSee('Ringkasan Transaksi');
        $this->actingAs($buyer)->get(route('admin.users.index'))->assertRedirect('/');
        $this->get(route('admin.products.index'))->assertRedirect('/');
    }

    private function orderFor(User $buyer, string $number, string $status): Order
    {
        return Order::create([
            'user_id' => $buyer->id,
            'order_number' => $number,
            'customer_name' => $buyer->name,
            'customer_phone' => '08000000',
            'customer_address' => 'Alamat Tes',
            'total' => 500,
            'status' => $status,
        ]);
    }

    private function productFor(User $seller): Product
    {
        return Product::create([
            'user_id' => $seller->id,
            'name' => 'Benih untuk tes admin',
            'slug' => 'benih-tes-admin',
            'price' => 500,
            'stock' => 2,
        ]);
    }
}
