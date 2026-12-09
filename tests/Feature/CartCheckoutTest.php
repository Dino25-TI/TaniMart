<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use PDO;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    private User $buyer;
    private User $seller;
    private Product $product;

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

        $this->buyer = User::factory()->create();
        $this->seller = User::factory()->create();
        $this->product = Product::create([
            'user_id' => $this->seller->id,
            'name' => 'Produk Tes',
            'slug' => 'produk-tes',
            'price' => 500,
            'stock' => 2,
            'status' => 'tersedia',
        ]);
    }

    public function test_cart_add_update_display_and_remove(): void
    {
        $this->actingAs($this->buyer);
        $productId = $this->product->id;
        $update = route('cart.update', $productId);

        $this->post(route('cart.add', $this->product->slug))->assertRedirect(route('cart.index'));
        $this->post($update, ['aksi' => 'tambah'])->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertOk()->assertViewHas('keranjang', function (array $items) use ($productId) {
            return count($items) === 1 && $items[$productId]['jumlah'] === 2 && $items[$productId]['stok'] === 2;
        });

        $this->from(route('cart.index'))->post($update, ['aksi' => 'tambah'])
            ->assertSessionHas('error', 'Jumlah produk melebihi stok tersedia.');
        $this->post(route('cart.add', $productId))
            ->assertSessionHas('error', 'Jumlah produk melebihi stok tersedia.');
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $productId, 'quantity' => 2]);

        $this->post($update, ['aksi' => 'kurang'])->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $productId, 'quantity' => 1]);
        $this->post($update, ['aksi' => 'kurang'])->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('cart_items', 0);

        $this->post(route('cart.add', $productId))->assertRedirect(route('cart.index'));
        $this->post(route('cart.remove', $productId))->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_rejects_unavailable_and_own_products_and_isolates_buyers(): void
    {
        $productId = $this->product->id;
        $add = route('cart.add', $productId);
        $otherBuyer = User::factory()->create();

        $this->actingAs($this->seller)->post($add)
            ->assertSessionHas('error', 'Kamu tidak dapat membeli produk sendiri.');

        $this->product->update(['stock' => 0]);
        $this->actingAs($this->buyer)->post($add)
            ->assertSessionHas('error', 'Stok produk habis. Silakan pilih produk lain.');
        $this->product->update(['stock' => 2, 'status' => 'habis']);
        $this->post($add)->assertSessionHas('error', 'Produk sedang tidak tersedia.');
        $this->assertDatabaseCount('cart_items', 0);

        $this->product->update(['status' => 'tersedia']);
        $this->post($add)->assertRedirect(route('cart.index'));
        $this->actingAs($otherBuyer)->get(route('cart.index'))->assertOk()->assertViewHas('keranjang', []);
        $this->post(route('cart.update', $productId), ['aksi' => 'kurang'])->assertNotFound();
        $this->post(route('cart.remove', $productId))->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $productId, 'quantity' => 1]);
    }

    public function test_checkout_reserves_stock_once_and_removes_only_selected_items(): void
    {
        $otherProduct = $this->product->replicate();
        $otherProduct->slug = 'produk-lain';
        $otherProduct->save();
        $this->actingAs($this->buyer);
        $this->post(route('cart.add', $this->product->id))->assertRedirect(route('cart.index'));
        $this->post(route('cart.add', $otherProduct->id))->assertRedirect(route('cart.index'));
        $this->selectProductForCheckout();

        $this->post(route('checkout.store'), $this->checkoutInput())->assertRedirect('/pesanan-berhasil');
        $this->post(route('checkout.store'), $this->checkoutInput())->assertRedirect('/keranjang');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('orders', ['user_id' => $this->buyer->id, 'status' => 'belum_bayar', 'inventory_deducted' => 1, 'total' => 500]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 1]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id, 'stock' => 2]);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $this->product->id]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $otherProduct->id]);
    }

    public function test_checkout_rechecks_stock_before_creating_an_order(): void
    {
        $this->actingAs($this->buyer);
        $this->post(route('cart.add', $this->product->id))->assertRedirect(route('cart.index'));
        $this->selectProductForCheckout();
        $this->product->update(['stock' => 0]);

        $this->from(route('checkout'))->post(route('checkout.store'), $this->checkoutInput())
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('stok');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $this->product->id, 'quantity' => 1]);
    }

    public function test_seller_processes_and_ships_only_their_own_order(): void
    {
        $order = $this->checkoutPaidOrder();
        $shipping = ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'RESI-TES'];

        $this->actingAs($this->buyer)->get(route('pesanan.penjual'))->assertOk()->assertDontSee($order->order_number);
        $this->post(route('orders.start-processing', $order))->assertForbidden();
        $this->post(route('pesanan.ship', $order), $shipping)->assertForbidden();

        $this->actingAs($this->seller)->get(route('pesanan.penjual', ['tab' => 'perlu_dikemas']))
            ->assertOk()->assertSee($order->order_number)->assertSee('Mulai Proses Pesanan');
        $this->post(route('pesanan.ship', $order), $shipping)->assertSessionHas('error');
        $this->post(route('orders.start-processing', $order))->assertSessionHas('success');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diproses']);
        $this->post(route('pesanan.ship', $order), $shipping)->assertSessionHas('success');
        $this->get(route('pesanan.penjual', ['tab' => 'dikirim']))->assertOk()->assertSee('RESI-TES');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dikirim', 'tracking_number' => 'RESI-TES']);

        $this->actingAs($this->buyer)->post(route('pesanan.confirm', $order))->assertSessionHas('success');
        $this->get(route('pesanan.riwayat'))->assertRedirect(route('pesanan.saya'));
        $this->get(route('pesanan.saya', ['tab' => 'selesai']))->assertOk()->assertSee($order->order_number);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'selesai']);
    }

    public function test_seller_approval_blocks_shipping_and_restores_stock_once(): void
    {
        $order = $this->checkoutPaidOrder();
        $review = route('pesanan.cancel.review', $order);
        $this->actingAs($this->seller)->post(route('orders.start-processing', $order))->assertSessionHas('success');
        $this->actingAs($this->buyer)->post(route('pesanan.cancel', $order), ['reason' => 'Pesanan tes'])
            ->assertSessionHas('success');
        $this->post($review, ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($this->seller)->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'RESI-TES'])
            ->assertSessionHas('error', 'Pengiriman ditahan karena ada permintaan pembatalan.');
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 1]);
        $this->post($review, ['decision' => 'approve'])->assertSessionHas('success');
        $this->post($review, ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 2]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dibatalkan', 'inventory_deducted' => 0]);
        $this->get(route('pesanan.penjual', ['tab' => 'dibatalkan']))->assertOk()
            ->assertSee('Dibatalkan (1)')->assertSee($order->order_number);
    }

    public function test_legacy_order_can_ship_after_a_seller_rejects_cancellation(): void
    {
        $order = $this->checkoutPaidOrder();
        $this->actingAs($this->seller)->post(route('orders.start-processing', $order))->assertSessionHas('success');

        // Historical orders can contain approvals for several sellers.
        $order->cancellationApprovals()->createMany([
            ['seller_id' => $this->seller->id, 'status' => 'pending'],
            ['seller_id' => User::factory()->create()->id, 'status' => 'pending'],
        ]);
        $this->post(route('pesanan.cancel.review', $order), ['decision' => 'reject'])->assertSessionHas('success');
        $this->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'RESI-TES'])->assertSessionHas('success');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dikirim', 'inventory_deducted' => 1]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 1]);
    }

    public function test_processed_order_allows_three_cancellation_requests_and_rejects_the_fourth(): void
    {
        $order = $this->checkoutPaidOrder();
        $request = route('pesanan.cancel', $order);
        $review = route('pesanan.cancel.review', $order);
        $this->actingAs($this->seller)->post(route('orders.start-processing', $order))->assertSessionHas('success');

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->actingAs($this->buyer)->post($request, ['reason' => "Pengajuan tes $attempt"])
                ->assertSessionHas('success', "Pengajuan pembatalan ke-$attempt dari 3 terkirim. Menunggu persetujuan penjual.");
            $this->post($request, ['reason' => 'Pengajuan duplikat'])
                ->assertSessionHas('error', 'Permintaan sebelumnya masih menunggu keputusan penjual.');
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'cancellation_attempts' => $attempt]);
            $this->actingAs($this->seller)->post($review, ['decision' => 'reject'])->assertSessionHas('success');
        }

        $this->actingAs($this->buyer)->post($request, ['reason' => 'Pengajuan keempat'])
            ->assertSessionHas('error', 'Batas maksimal 3 pengajuan pembatalan tercapai.');
        $this->get(route('pesanan.saya', ['tab' => 'dikemas']))
            ->assertOk()->assertSee('Batas maksimal 3 kali pengajuan');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diproses', 'cancellation_attempts' => 3]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 1]);
    }

    public function test_order_can_be_cancelled_without_approval_before_processing_starts(): void
    {
        $order = $this->checkoutPaidOrder();

        $this->post(route('pesanan.cancel', $order), ['reason' => 'Pesanan tes'])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('order_cancellation_approvals', 0);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dibatalkan', 'cancellation_attempts' => 0, 'inventory_deducted' => 0]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 2]);
    }

    public function test_buyer_order_tabs_group_legacy_statuses_and_hide_other_buyers_orders(): void
    {
        $tabs = [
            'belum_bayar' => ['belum_bayar', 'pending'],
            'dikemas' => ['dikemas', 'diproses'],
            'dikirim' => ['dikirim'],
            'selesai' => ['selesai'],
            'dibatalkan' => ['dibatalkan', 'batal'],
        ];
        $order = $this->checkoutPaidOrder();

        foreach ($tabs as $statuses) {
            foreach ($statuses as $status) {
                $order->replicate()->fill(['order_number' => 'TES-' . $status, 'status' => $status])->save();
            }
        }
        $otherOrder = $order->replicate()->fill(['order_number' => 'TES-PEMBELI-LAIN', 'user_id' => $this->seller->id]);
        $otherOrder->save();
        $order->delete();

        $all = $this->get(route('pesanan.saya'))->assertOk()->assertDontSee($otherOrder->order_number);
        $all->assertViewHas('counts', ['semua' => 8] + array_map('count', $tabs));

        foreach ($tabs as $tab => $statuses) {
            $expected = array_map(static fn (string $status) => 'TES-' . $status, $statuses);
            $this->get(route('pesanan.saya', ['tab' => $tab]))->assertOk()->assertViewHas('orders',
                static fn ($orders) => $orders->pluck('order_number')->sort()->values()->all() === collect($expected)->sort()->values()->all()
            );
        }
    }

    private function checkoutPaidOrder(): Order
    {
        $this->actingAs($this->buyer)->post(route('cart.add', $this->product->id))->assertRedirect(route('cart.index'));
        $this->selectProductForCheckout();
        $this->post(route('checkout.store'), $this->checkoutInput())
            ->assertRedirect('/pesanan-berhasil');

        $order = Order::sole();
        $order->update(['status' => 'dikemas', 'paid_at' => now()]);
        return $order;
    }

    public function test_cod_checkout_is_rejected_without_reserving_stock(): void
    {
        $this->actingAs($this->buyer)->post(route('cart.add', $this->product->id))->assertRedirect(route('cart.index'));
        $this->selectProductForCheckout();
        $this->post(route('checkout.store'), array_replace($this->checkoutInput(), [
            'metode_bayar' => 'COD (Bayar di Tempat)',
        ]))->assertSessionHasErrors('metode_bayar');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 2]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $this->product->id]);
    }

    private function selectProductForCheckout(): void
    {
        $this->get(route('checkout', ['selection_submitted' => '1', 'selected_items' => [$this->product->id]]))
            ->assertOk()->assertViewIs('checkout');
    }

    private function checkoutInput(): array
    {
        return ['nama' => 'Pembeli Tes', 'telepon' => '0800000000', 'alamat' => 'Alamat Tes', 'metode_bayar' => 'Transfer Bank'];
    }
}
