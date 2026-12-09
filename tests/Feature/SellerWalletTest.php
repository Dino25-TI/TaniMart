<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SellerWithdrawal;
use App\Models\User;
use App\Services\SellerBalance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SellerWalletTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('SQLite required');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'midtrans.is_production' => false]);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Storage::fake('local');
    }

    public function test_paid_sales_release_on_completion_and_withdrawals_reserve_balance_once(): void
    {
        $seller = $this->seller();
        $order = $this->sale($seller);
        $service = app(SellerBalance::class);
        $this->assertSame(500, $service->forSeller($seller)['held']);
        $this->assertSame(0, $service->forSeller($seller)['available']);
        $order->update(['status' => 'selesai', 'completed_at' => now()]);
        $this->assertSame(500, $service->forSeller($seller)['available']);
        $data = ['amount' => 400, 'request_key' => (string) Str::uuid()];
        $this->actingAs($seller)->get(route('seller.wallet'))->assertOk()->assertSee('Simulasi Sandbox');
        $this->post(route('seller.withdrawals.store'), $data)->assertRedirect(route('seller.wallet'));
        $this->post(route('seller.withdrawals.store'), $data)->assertRedirect(route('seller.wallet'));
        $this->assertDatabaseCount('seller_withdrawals', 1);
        $this->assertSame(100, $service->forSeller($seller)['available']);
        $this->post(route('seller.withdrawals.store'), ['amount' => 101, 'request_key' => (string) Str::uuid()])
            ->assertSessionHasErrors('amount');
        $withdrawal = SellerWithdrawal::sole();
        $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'rejected', 'not_transferred' => '1', 'review_note' => 'Tes'])->assertRedirect('/');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'rejected', 'not_transferred' => '1', 'review_note' => 'Tes'])
            ->assertSessionHas('success');
        $this->assertSame(500, $service->forSeller($seller)['available']);
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 500, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $latest = SellerWithdrawal::latest('id')->first();
        $this->actingAs($admin)->post(route('admin.withdrawals.claim', $latest))->assertSessionHas('success');
        $proof = UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aRKkAAAAASUVORK5CYII='));
        $this->actingAs($admin)->get(route('admin.withdrawals.index'))->assertOk()->assertSee('Bank Tes');
        $this->post(route('admin.withdrawals.review', $latest), ['decision' => 'completed', 'amount' => 500, 'recipient_confirmed' => '1', 'reference' => 'SIMULASI-001', 'proof' => $proof])
            ->assertSessionHas('success');
        $this->post(route('admin.withdrawals.review', $latest), ['decision' => 'rejected', 'not_transferred' => '1', 'review_note' => 'Ulang'])->assertSessionHas('error');
        $this->assertSame(500, $service->forSeller($seller)['paid']);
        $this->assertSame(0, $service->forSeller($seller)['available']);
        $this->actingAs($seller)->get(route('withdrawals.proof', $latest))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs(User::factory()->create())->get(route('withdrawals.proof', $latest))->assertForbidden();
    }

    public function test_refunded_unpaid_and_other_sellers_sales_never_increase_available_balance(): void
    {
        $seller = $this->seller();
        $order = $this->sale($seller);
        $order->update(['status' => 'selesai', 'refund_status' => 'pending']);
        $service = app(SellerBalance::class);
        $this->assertSame(0, $service->forSeller($seller)['available']);
        $order->update(['refund_status' => null, 'paid_at' => null]);
        $this->assertSame(0, $service->forSeller($seller)['available']);
        $this->assertSame(0, $service->forSeller(User::factory()->create())['held']);
        config(['midtrans.is_production' => true]);
        $order->update(['paid_at' => now()]);
        $this->assertSame(0, $service->forSeller($seller)['available']);
    }

    public function test_refund_after_withdrawal_reservation_blocks_payout_and_rejection_releases_reservation(): void
    {
        $seller = $this->seller();
        $order = $this->sale($seller);
        $order->update(['status' => 'selesai']);
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 500, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $withdrawal = SellerWithdrawal::sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $order->update(['status' => 'dibatalkan', 'refund_status' => 'pending']);
        $balance = app(SellerBalance::class)->forSeller($seller);
        $this->assertSame(500, $balance['shortfall']);
        $this->assertSame(0, $balance['available']);
        $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'completed', 'amount' => 500,
            'recipient_confirmed' => 1, 'reference' => 'SHOULD-NOT-TRANSFER', 'proof' => UploadedFile::fake()->image('proof.png')])->assertSessionHas('error');
        $this->assertSame('processing', $withdrawal->fresh()->status);
        $this->assertDatabaseCount('manual_transfer_receipts', 0);
        $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'rejected', 'not_transferred' => 1,
            'review_note' => 'Dibatalkan karena refund aktif, belum ada transfer.'])->assertSessionHas('success');
        $balance = app(SellerBalance::class)->forSeller($seller);
        $this->assertSame(0, $balance['shortfall']);
        $this->assertSame(0, $balance['available']);
        $this->assertSame(0, $balance['pending']);
    }

    private function seller(): User
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $seller->sellerVerifications()->create([
            'legal_name' => 'Tes', 'address' => 'Alamat tes', 'bank_name' => 'Bank Tes',
            'account_holder' => 'Penjual Tes', 'account_number' => '0012345678',
            'identity_path' => 'unused', 'identity_mime' => 'image/png', 'status' => 'approved',
        ]);
        return $seller;
    }

    private function sale(User $seller): Order
    {
        $order = Order::create(['user_id' => User::factory()->create()->id, 'order_number' => 'TM-WALLET-TEST',
            'customer_name' => 'Tes', 'customer_phone' => '000', 'customer_address' => 'Tes',
            'payment_method' => 'Transfer Bank', 'paid_at' => now(), 'status' => 'dikemas', 'total' => 500]);
        $order->items()->create(['seller_id' => $seller->id, 'product_name' => 'Produk Tes',
            'quantity' => 1, 'price' => 500, 'subtotal' => 500]);
        DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'paid_at' => now(), 'transaction_status' => 'settlement', 'is_production' => false]);
        return $order;
    }
}
