<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SellerWithdrawal;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('SQLite required');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'midtrans.is_production' => false,
            'midtrans.server_key' => 'fake-key', 'logging.default' => 'null']);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    public function test_abandoned_checkout_restores_stock_once_and_active_gateway_keeps_stock_reserved(): void
    {
        [$order, $product] = $this->order('belum_bayar');
        $order->update(['paid_at' => null, 'payment_due_at' => now()->subMinute()]);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);

        [$active, $secondProduct] = $this->order('belum_bayar');
        $active->update(['paid_at' => null, 'payment_due_at' => now()->subMinute()]);
        DB::table('midtrans_payments')->insert(['order_id' => $active->id, 'order_number' => $active->order_number,
            'gross_amount' => 500, 'transaction_status' => 'pending']);
        Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response([], 503)]);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertSame('belum_bayar', $active->fresh()->status);
        $this->assertSame(2, $secondProduct->fresh()->stock);
        $this->assertNotNull($active->fresh()->midtrans_cancel_requested_at);
    }

    public function test_delivery_requires_evidence_and_complaints_block_auto_completion_until_resolved(): void
    {
        [$order, $product, $seller, $buyer] = $this->order('dikirim');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.orders.delivered', $order), ['proof' => $this->image()])
            ->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('orders.complain', $order), ['reason' => 'Barang rusak', 'evidence' => $this->image()])
            ->assertSessionHas('success');
        $this->post(route('pesanan.confirm', $order))->assertSessionHas('error');
        $this->travel(3)->days();
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertSame('dikirim', $order->fresh()->status);
        $this->actingAs($admin)->post(route('admin.orders.complaint.review', $order),
            ['decision' => 'return_required', 'review_note' => 'Kirim ke alamat toko tes'])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('orders.return.ship', $order), ['return_tracking' => 'KURIR-RETUR-001'])
            ->assertSessionHas('success');
        $this->actingAs($seller)->get(route('orders.resolution', $order))->assertOk()->assertSee('KURIR-RETUR-001');
        $this->post(route('orders.return.receive', $order))->assertSessionHas('success');
        $this->post(route('orders.return.receive', $order))->assertStatus(422);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame('pending', $order->fresh()->refund_status);
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->actingAs(User::factory()->create())->get(route('orders.resolution.proof', [$order, 'complaint']))->assertForbidden();
        $this->actingAs($buyer)->get(route('orders.resolution.proof', [$order, 'complaint']))->assertOk();
    }

    public function test_proven_delivery_auto_completes_once_and_unproven_delivery_notifies_admin(): void
    {
        [$order] = $this->order('dikirim');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.orders.delivered', $order), ['proof' => $this->image()])->assertSessionHas('success');
        $this->travel(3)->days();
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $completedAt = $order->fresh()->completed_at;
        $this->assertSame('selesai', $order->fresh()->status);
        $this->assertNotNull($completedAt);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertTrue($completedAt->eq($order->fresh()->completed_at));
        [$unproven] = $this->order('dikirim');
        $unproven->update(['shipped_at' => now()->subDays(8)]);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertSame('dikirim', $unproven->fresh()->status);
        $this->assertDatabaseHas('marketplace_notices', ['user_id' => $admin->id, 'event_key' => "delivery-followup-{$unproven->id}"]);
    }

    public function test_admin_can_resolve_a_stalled_return_without_restoring_unreceived_stock(): void
    {
        [$order, $product, $seller, $buyer] = $this->order('dikirim');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($buyer)->post(route('orders.complain', $order), ['reason' => 'Barang tidak sesuai', 'evidence' => $this->image()])
            ->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.orders.complaint.review', $order),
            ['decision' => 'return_required', 'review_note' => 'Kembalikan ke toko'])->assertSessionHas('success');
        $this->post(route('admin.orders.complaint.review', $order),
            ['decision' => 'refund', 'review_note' => 'Kasus ditinjau admin dan refund disetujui'])->assertSessionHas('success');
        $this->assertSame('pending', $order->fresh()->refund_status);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame('dibatalkan', $order->fresh()->status);
    }

    public function test_only_claiming_admin_can_complete_or_release_a_withdrawal(): void
    {
        [$order, $product, $seller] = $this->order('selesai');
        DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'transaction_status' => 'settlement', 'paid_at' => now()]);
        $seller->sellerVerifications()->create(['legal_name' => 'Tes', 'address' => 'Tes', 'bank_name' => 'Bank Tes',
            'account_holder' => 'Tes', 'account_number' => '0012345678', 'identity_path' => 'unused', 'identity_mime' => 'image/png', 'status' => 'approved']);
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 500, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $withdrawal = SellerWithdrawal::sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->actingAs($other)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('error');
        $this->post(route('admin.withdrawals.review', $withdrawal),
            ['decision' => 'completed', 'amount' => 500, 'recipient_confirmed' => '1', 'reference' => 'TEST', 'proof' => $this->image()])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.withdrawals.release', $withdrawal), ['review_note' => 'Belum transfer'])
            ->assertSessionHasErrors('not_transferred');
        $this->post(route('admin.withdrawals.release', $withdrawal), ['review_note' => 'Belum transfer', 'not_transferred' => '1'])
            ->assertSessionHas('success');
        $this->actingAs($other)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'completed', 'amount' => 500, 'recipient_confirmed' => '1', 'reference' => 'SIMULASI', 'proof' => $this->image()])
            ->assertSessionHas('success');
        $this->actingAs($seller)->get(route('seller.wallet'))->assertOk()->assertSee('Lihat bukti transfer');
        $this->assertSame(0, (int) DB::table('seller_balance_entries')->where('seller_id', $seller->id)->sum('available_delta'));
        $this->assertDatabaseHas('marketplace_audit_entries', ['actor_id' => $other->id, 'subject_id' => $withdrawal->id, 'action' => 'completed']);
    }

    public function test_password_reset_delivers_a_token_and_rejects_reuse(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'NewTestPassword123',
            'password_confirmation' => 'NewTestPassword123'];
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewTestPassword123', $user->fresh()->password));
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_processing_admin_cannot_be_demoted_and_stale_claim_can_be_reassigned(): void
    {
        [, , $seller] = $this->order('selesai');
        $owner = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $withdrawal = SellerWithdrawal::create(['seller_id' => $seller->id, 'request_key' => (string) Str::uuid(),
            'amount' => 100, 'bank_name' => 'Tes', 'account_holder' => 'Tes', 'account_number' => '0012345678', 'is_sandbox' => true]);
        $this->actingAs($owner)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->actingAs($other)->post(route('admin.users.toggle-role', $owner))->assertSessionHas('error');
        $this->delete(route('admin.users.delete', $owner))->assertSessionHas('error');
        $data = ['review_note' => 'Mutasi bank diperiksa, belum ada transfer.', 'not_transferred' => '1'];
        $this->post(route('admin.withdrawals.reassign', $withdrawal), $data)->assertSessionHas('error');
        $this->travel(25)->hours();
        $this->post(route('admin.withdrawals.reassign', $withdrawal), $data)->assertSessionHas('success');
        $this->assertSame($other->id, (int) $withdrawal->fresh()->claimed_by);
        $this->actingAs($owner)->post(route('admin.withdrawals.release', $withdrawal), $data)->assertSessionHas('error');
        $this->actingAs($other)->post(route('admin.users.toggle-role', $owner))->assertSessionHas('success');
        $this->assertSame('user', $owner->fresh()->role);
    }

    public function test_shipping_requires_a_real_tracking_number(): void
    {
        [$order, , $seller] = $this->order('diproses');
        $this->actingAs($seller)->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes'])
            ->assertSessionHasErrors('tracking_number');
        $this->assertSame('diproses', $order->fresh()->status);
        $this->assertNull($order->fresh()->tracking_number);
        $this->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'JNE123456789'])
            ->assertSessionHas('success');
        $this->assertSame('JNE123456789', $order->fresh()->tracking_number);
    }

    public function test_overdue_paid_orders_notify_seller_and_admin_without_cancelling_or_spamming(): void
    {
        [$order, , $seller] = $this->order('dikemas');
        $admin = User::factory()->create(['role' => 'admin']);
        $order->update(['paid_at' => now()->subHours(49)]);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $key = "overdue-orders-{$order->id}-" . now()->format('Y-m-d');
        $this->assertSame(2, DB::table('marketplace_notices')->where('event_key', $key)->count());
        $this->assertDatabaseHas('marketplace_notices', ['user_id' => $seller->id, 'event_key' => $key]);
        $this->assertDatabaseHas('marketplace_notices', ['user_id' => $admin->id, 'event_key' => $key]);
        $this->assertSame('dikemas', $order->fresh()->status);
        $this->actingAs($admin)->get(route('admin.follow-up.index'))->assertOk()->assertSee($order->order_number);
    }

    public function test_transfer_reference_cannot_be_used_for_two_payouts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (range(1, 2) as $index) {
            [$order, , $seller] = $this->order('selesai');
            DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
                'gross_amount' => 500, 'transaction_status' => 'settlement', 'paid_at' => now()]);
            $withdrawal = SellerWithdrawal::create(['seller_id' => $seller->id, 'request_key' => (string) Str::uuid(),
                'amount' => 500, 'bank_name' => 'Tes', 'account_holder' => 'Tes', 'account_number' => '0012345678', 'is_sandbox' => true]);
            $this->actingAs($admin)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
            $response = $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'completed', 'amount' => 500,
                'reference' => 'BANK-DUPLICATE-TEST', 'recipient_confirmed' => '1', 'proof' => $this->image()]);
            if ($index === 1) {
                $response->assertSessionHas('success');
            } else {
                $response->assertSessionHasErrors('reference');
                $this->assertSame('processing', $withdrawal->fresh()->status);
            }
        }
        $this->assertDatabaseCount('manual_transfer_receipts', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('withdrawal-proofs'));
        $this->get(route('admin.transfer-records.index'))->assertOk()->assertSee('BANK-DUPLICATE-TEST')
            ->assertSee('0012345678')->assertSee('Bukti transfer');
        $this->actingAs(User::factory()->create())->get(route('admin.transfer-records.index'))->assertRedirect('/');
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function test_checkout_webhook_shipping_receipt_and_payout_form_one_complete_workflow(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $seller->sellerVerifications()->create(['legal_name' => 'Tes', 'address' => 'Tes', 'bank_name' => 'Bank Tes',
            'account_holder' => 'Penjual Tes', 'account_number' => '0012345678', 'identity_path' => 'unused',
            'identity_mime' => 'image/png', 'status' => 'approved']);
        $product = Product::create(['user_id' => $seller->id, 'name' => 'Produk Alur Lengkap',
            'slug' => 'alur-lengkap', 'price' => 500, 'stock' => 2]);
        $this->actingAs($buyer)->post(route('cart.add', $product->id))->assertRedirect();
        $this->get(route('checkout', ['selection_submitted' => '1', 'selected_items' => [$product->id]]))->assertOk();
        $this->post(route('checkout.store'), ['nama' => 'Pembeli Tes', 'telepon' => '0800000',
            'alamat' => 'Alamat Tes', 'metode_bayar' => 'Transfer Bank'])->assertRedirect('/pesanan-berhasil');
        $order = Order::sole();
        DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'transaction_status' => 'pending']);
        config(['midtrans.client_key' => 'fake-client', 'midtrans.signature_secret_key' => 'fake-signature']);
        \Mockery::mock('alias:Midtrans\Transaction')->shouldReceive('status')->with($order->order_number)->once()
            ->andReturn((object) ['order_id' => $order->order_number, 'gross_amount' => '500.00', 'transaction_status' => 'settlement']);
        $this->postJson('/midtrans/webhook', ['order_id' => $order->order_number, 'status_code' => '200',
            'gross_amount' => '500.00', 'signature_key' => hash('sha512', $order->order_number . '200500.00fake-signature')])->assertOk();
        $this->actingAs($seller)->get(route('seller.wallet'))->assertOk();
        $this->assertSame(500, app(\App\Services\SellerBalance::class)->forSeller($seller)['held']);
        $this->post(route('orders.start-processing', $order))->assertSessionHas('success');
        $this->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'RESI-E2E'])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('pesanan.confirm', $order))->assertSessionHas('success');
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 500, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $withdrawal = SellerWithdrawal::sole();
        $this->actingAs($admin)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->post(route('admin.withdrawals.review', $withdrawal),
            ['decision' => 'completed', 'amount' => 500, 'recipient_confirmed' => '1', 'reference' => 'SIMULASI-E2E', 'proof' => $this->image()])->assertSessionHas('success');
        $this->actingAs($seller)->get(route('seller.wallet'))->assertOk()->assertSee('Lihat bukti transfer');
        $this->get(route('withdrawals.proof', $withdrawal))->assertOk();
        $this->assertSame(0, app(\App\Services\SellerBalance::class)->forSeller($seller)['available']);
        $this->assertSame(500, app(\App\Services\SellerBalance::class)->forSeller($seller)['paid']);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_account_change_waits_for_admin_and_never_rewrites_an_existing_withdrawal(): void
    {
        [$order, $product, $seller] = $this->order('selesai');
        DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'transaction_status' => 'settlement', 'paid_at' => now()]);
        $seller->sellerVerifications()->create(['legal_name' => 'Tes', 'address' => 'Tes', 'bank_name' => 'Bank Lama',
            'account_holder' => 'Tes', 'account_number' => '0012345678', 'identity_path' => 'unused',
            'identity_mime' => 'image/png', 'status' => 'approved']);
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 200, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $oldWithdrawal = SellerWithdrawal::sole();
        $this->get(route('seller.verification.show', ['ubah_rekening' => 1]))->assertOk()->assertSee('Nama bank');
        $this->post(route('seller.verification.store'), ['legal_name' => 'Tes', 'seller_address' => 'Alamat tes',
            'bank_name' => 'Bank Baru', 'account_holder' => 'Tes', 'account_number' => '0098765432',
            'identity_document' => $this->image(), 'account_change' => 1])->assertRedirect();
        $application = $seller->sellerVerifications()->latest('id')->first();
        $this->assertSame('pending', $application->status);
        $this->assertSame('0012345678', $seller->sellerVerifications()->where('status', 'approved')->latest('id')->first()->account_number);
        $this->get(route('seller.wallet'))->assertOk()->assertSee('Bank Lama')->assertDontSee('Bank Baru');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.sellers.review', $application), ['status' => 'approved'])->assertSessionHas('success');
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 200, 'request_key' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame('0012345678', $oldWithdrawal->fresh()->account_number);
        $this->assertSame('0098765432', SellerWithdrawal::latest('id')->first()->account_number);
        $this->get(route('notices.index'))->assertOk()->assertSee('Verifikasi penjual: disetujui');
        $notice = DB::table('marketplace_notices')->where('user_id', $seller->id)->first();
        $this->actingAs(User::factory()->create())->post(route('notices.read', $notice->id))->assertNotFound();
        $this->actingAs($seller)->post(route('notices.read', $notice->id))->assertRedirect($notice->path);
    }

    public function test_seller_response_is_private_once_only_and_decision_keeps_reason_in_audit(): void
    {
        [$order, , $seller, $buyer] = $this->order('dikirim');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($buyer)->post(route('orders.complain', $order), ['reason' => 'Barang rusak', 'evidence' => $this->image()])->assertSessionHas('success');
        $route = route('orders.complaint.respond', $order);
        $this->actingAs(User::factory()->create())->post($route, ['response' => 'Tanggapan pihak lain'])->assertForbidden();
        $this->actingAs($seller)->post($route, ['response' => 'Kemasan rusak saat perjalanan.'])->assertSessionHas('success');
        $this->post($route, ['response' => 'Mengganti tanggapan lama'])->assertSessionHasErrors('response');
        $this->assertDatabaseCount('order_complaint_responses', 1);
        $this->actingAs($buyer)->get(route('orders.resolution', $order))->assertOk()->assertSee('Kemasan rusak saat perjalanan.');
        $this->assertDatabaseHas('marketplace_notices', ['user_id' => $admin->id,
            'event_key' => "order-{$order->id}-seller-response-{$seller->id}"]);
        $this->actingAs($admin)->post(route('admin.orders.complaint.review', $order), ['decision' => 'refund',
            'review_note' => 'Bukti kerusakan diterima, refund disetujui.'])->assertSessionHas('success');
        $this->get(route('admin.activity.index'))->assertOk()->assertSee('Bukti kerusakan diterima, refund disetujui.');
        $this->actingAs($seller)->post($route, ['response' => 'Tanggapan setelah selesai'])->assertStatus(422);
        $this->assertSame('pending', $order->fresh()->refund_status);
    }

    public function test_unreceived_delivery_complaint_blocks_completion_and_withdrawal_until_resolved(): void
    {
        [$order, , $seller, $buyer] = $this->order('dikirim');
        DB::table('midtrans_payments')->insert(['order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'transaction_status' => 'settlement', 'paid_at' => now()]);
        $this->actingAs($buyer)->post(route('orders.complain', $order), ['reason' => 'Barang belum sampai', 'evidence' => $this->image()])->assertSessionHas('success');
        $this->travel(10)->days();
        $this->artisan('marketplace:maintain-orders')->assertExitCode(0);
        $this->assertSame('dikirim', $order->fresh()->status);
        $this->assertSame(0, app(\App\Services\SellerBalance::class)->forSeller($seller)['available']);
        $this->assertSame(500, app(\App\Services\SellerBalance::class)->forSeller($seller)['held']);
        $this->actingAs($seller)->post(route('seller.withdrawals.store'), ['amount' => 500, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('amount');
        $this->actingAs($buyer)->post(route('pesanan.confirm', $order))->assertSessionHas('error');
    }

    public function test_shipping_notification_is_immediate_idempotent_and_leads_to_visible_tracking(): void
    {
        [$order, , $seller, $buyer] = $this->order('diproses');
        $this->actingAs($seller)->post(route('pesanan.ship', $order), ['shipping_courier' => 'Kurir Tes', 'tracking_number' => 'RESI-NOTIF-1'])->assertSessionHas('success');
        $key = "order-{$order->id}-dikirim-";
        $this->assertDatabaseHas('marketplace_notices', ['user_id' => $buyer->id, 'event_key' => $key]);
        $before = DB::table('marketplace_notices')->where('event_key', $key)->count();
        app(\App\Services\MarketplaceActivity::class)->orderStatus($order->fresh());
        $this->assertSame($before, DB::table('marketplace_notices')->where('event_key', $key)->count());
        $notice = DB::table('marketplace_notices')->where('event_key', $key)->where('user_id', $buyer->id)->first();
        $this->actingAs($buyer)->post(route('notices.read', $notice->id))->assertRedirect('/pesanan-saya');
        $this->get('/pesanan-saya')->assertOk()->assertSee('RESI-NOTIF-1');
        $this->get(route('orders.resolution', $order))->assertOk()->assertSee('RESI-NOTIF-1');
    }

    public function test_withdrawal_decisions_live_on_detail_and_admin_badges_count_unfinished_tasks(): void
    {
        [, , $seller] = $this->order('selesai');
        $admin = User::factory()->create(['role' => 'admin']);
        $withdrawal = SellerWithdrawal::create(['seller_id' => $seller->id, 'request_key' => (string) Str::uuid(),
            'amount' => 500, 'bank_name' => 'Bank Tes', 'account_holder' => 'Tes', 'account_number' => '0012345678', 'is_sandbox' => true]);
        $seller->sellerVerifications()->create(['legal_name' => 'Tes', 'address' => 'Tes', 'bank_name' => 'Bank Tes',
            'account_holder' => 'Tes', 'account_number' => '0012345678', 'identity_path' => 'unused', 'identity_mime' => 'image/png']);
        app(\App\Services\MarketplaceActivity::class)->notify($admin->id, 'test-unread', 'Pengajuan perlu diperiksa', '/admin/withdrawals');
        $this->actingAs($admin)->get(route('admin.withdrawals.index'))->assertOk()->assertSee('Lihat detail')
            ->assertSee(route('admin.withdrawals.show', $withdrawal), false)->assertDontSee('name="decision"', false);
        $detail = route('admin.withdrawals.show', $withdrawal);
        $this->get($detail)->assertOk()->assertSee('Ambil pengajuan');
        $this->from($detail)->post(route('admin.withdrawals.claim', $withdrawal))->assertSessionHas('success');
        $this->get($detail)->assertOk()->assertSee('name="decision"', false)->assertSee('data-rejection-fields', false);
        $counts = app(\App\Services\AdminTaskCounts::class)->forAdmin($admin->id);
        $this->assertSame(1, $counts['withdrawals']);
        $this->assertSame(1, $counts['verifications']);
        $this->assertSame(1, $counts['notices']);
        $this->post(route('admin.withdrawals.review', $withdrawal), ['decision' => 'rejected', 'review_note' => 'Data belum sesuai', 'not_transferred' => 1])->assertSessionHas('success');
        $this->assertSame(0, app(\App\Services\AdminTaskCounts::class)->forAdmin($admin->id)['withdrawals']);
        $this->get(route('admin.withdrawals.index'))->assertOk()->assertSee('Ditolak');
        $this->actingAs(User::factory()->create())->get($detail)->assertRedirect('/');
        $this->actingAs($admin)->get(route('admin.withdrawals.show', 999999))->assertNotFound();
    }

    private function order(string $status): array
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create();
        $product = Product::create(['user_id' => $seller->id, 'name' => 'Tes', 'slug' => (string) Str::uuid(), 'price' => 500, 'stock' => 2]);
        $order = Order::create(['user_id' => $buyer->id, 'order_number' => 'TM-' . Str::upper(Str::random(12)),
            'customer_name' => 'Tes', 'customer_phone' => '000', 'customer_address' => 'Tes', 'payment_method' => 'Transfer Bank',
            'status' => $status, 'total' => 500, 'paid_at' => now(), 'inventory_deducted' => true, 'shipped_at' => $status === 'dikirim' ? now() : null]);
        $order->items()->create(['seller_id' => $seller->id, 'product_id' => $product->id,
            'product_name' => 'Tes', 'quantity' => 1, 'price' => 500, 'subtotal' => 500]);
        return [$order, $product, $seller, $buyer];
    }

    private function image()
    {
        return UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aRKkAAAAASUVORK5CYII='));
    }
}
