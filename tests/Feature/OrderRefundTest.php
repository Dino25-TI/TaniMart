<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use PDO;
use Tests\TestCase;

class OrderRefundTest extends TestCase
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
            'midtrans.auto_refunds' => true,
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'fake-server',
            'logging.default' => 'null',
        ]);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Http::preventStrayRequests();
    }

    public function test_automatic_refund_waits_for_confirmation_and_never_resubmits_after_acknowledgement(): void
    {
        $order = $this->paidCancelledOrder('Transfer Bank');
        $reference = null;
        $gateway = $this->gateway($order);
        $stage = 'settlement';
        Http::fake(function (Request $request) use (&$reference, &$stage, $gateway) {
            if ($request->method() === 'POST') {
                $reference = $request['refund_key'];
                return Http::response(['status_code' => '200']);
            }
            if ($stage === 'settlement') {
                return Http::response($gateway);
            }
            return Http::response(array_replace($gateway, [
                'transaction_status' => 'refund',
                'refunds' => [[
                    'refund_key' => $reference,
                    'refund_amount' => '500.00',
                    'bank_confirmed_at' => $stage === 'confirmed' ? '2026-12-08 10:00:00' : null,
                ]],
            ]));
        });

        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'refund_status' => 'processing', 'refund_completed_at' => null]);
        $this->assertNotNull($order->fresh()->refund_submitted_at);
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        Http::assertSentCount(2);

        $this->travel(5)->minutes();
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $stage = 'waiting';
        $this->travel(5)->minutes();
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $this->assertSame('processing', $order->fresh()->refund_status);

        $stage = 'confirmed';
        $this->travel(5)->minutes();
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id, 'status' => 'dibatalkan', 'refund_status' => 'completed',
            'refund_reference' => $reference, 'inventory_deducted' => 0,
        ]);
        $this->assertNotNull($order->fresh()->refund_completed_at);
        $this->assertCount(1, Http::recorded(static fn (Request $request) => $request->method() === 'POST'));
    }

    public function test_ambiguous_refund_retries_with_the_same_key_only(): void
    {
        $order = $this->paidCancelledOrder('QRIS / E-Wallet');
        Http::fake(fn (Request $request) => $request->method() === 'POST'
            ? Http::response([], 503) : Http::response($this->gateway($order)));

        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $this->travel(5)->minutes();
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        $keys = Http::recorded(static fn (Request $request) => $request->method() === 'POST')
            ->map(static fn (array $entry) => $entry[0]['refund_key']);
        $this->assertCount(2, $keys);
        $this->assertCount(1, $keys->unique());
        $this->assertSame('processing', $order->fresh()->refund_status);
    }

    public function test_only_admin_can_record_a_completed_va_transfer_once(): void
    {
        $order = $this->paidCancelledOrder('Transfer Bank');
        $buyer = $order->user;
        $buyer->forceFill(['refund_bank' => 'Bank Tes', 'refund_account_holder' => 'Pembeli Tes', 'refund_account_number' => '0012345678'])->save();
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(
            array_replace($this->gateway($order), ['payment_type' => 'bank_transfer'])
        )]);
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        Http::assertSentCount(1);
        Http::assertNotSent(static fn (Request $request) => $request->method() === 'POST');
        $url = route('admin.refunds.complete', $order);
        $input = ['amount' => 500, 'refund_reference' => 'REF-TRANSFER-TEST', 'recipient_confirmed' => '1',
            'refund_proof' => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aRKkAAAAASUVORK5CYII='))];

        $this->actingAs($buyer)->post($url, $input)->assertRedirect('/');
        $this->get(route('pesanan.saya', ['tab' => 'dibatalkan']))->assertOk()->assertSee('Pengembalian dana ditinjau admin');
        $this->actingAs($admin)->get(route('admin.refunds.index'))->assertOk()->assertSee($order->order_number)
            ->assertSee('Transfer manual perlu ditangani admin');
        $this->post($url, ['amount' => 499] + $input)->assertSessionHas('error');
        $this->post($url, $input)->assertSessionHas('success');
        $this->post($url, $input)->assertSessionHas('error');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id, 'refund_status' => 'completed', 'refund_confirmed_by' => $admin->id,
            'refund_reference' => 'REF-TRANSFER-TEST', 'status' => 'dibatalkan', 'inventory_deducted' => 0,
        ]);
        $this->get(route('admin.refunds.index'))->assertOk()->assertDontSee($order->order_number);
        $proof = route('refund.proof', $order);
        $this->get($proof)->assertOk()->assertHeader('Content-Type', 'image/png');
        $other = User::factory()->create();
        $this->actingAs($other)->get($proof)->assertForbidden();
        $this->actingAs($buyer)->get($proof)->assertOk();
        $this->actingAs($buyer)->get(route('pesanan.saya', ['tab' => 'dibatalkan']))->assertOk()
            ->assertSee('Pengembalian dana selesai')->assertDontSee('REF-TRANSFER-TEST');
    }

    public function test_disabled_automation_and_mismatched_gateway_amount_do_not_send_refunds(): void
    {
        $order = $this->paidCancelledOrder('QRIS / E-Wallet');
        Http::fake(['https://api.sandbox.midtrans.com/*' => Http::sequence()
            ->push($this->gateway($order))
            ->push(array_replace($this->gateway($order), ['gross_amount' => '100.00']))]);
        config(['midtrans.auto_refunds' => false]);
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        Http::assertSentCount(1);
        $this->assertSame('pending', $order->fresh()->refund_status);

        $this->travel(5)->minutes();
        config(['midtrans.auto_refunds' => true]);
        $this->artisan('midtrans:process-refunds')->assertExitCode(0);
        Http::assertSentCount(2);
        Http::assertNotSent(static fn (Request $request) => $request->method() === 'POST');
        $this->assertSame('manual_review', $order->fresh()->refund_status);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function test_refund_webhook_reconciles_only_the_matching_confirmed_reference(): void
    {
        $order = $this->paidCancelledOrder('QRIS / E-Wallet');
        $order->update(['refund_attempts' => 1, 'refund_status' => 'processing']);
        config(['midtrans.signature_secret_key' => 'fake-signature-key', 'midtrans.client_key' => 'fake-client']);
        $reference = 'tm-' . substr(hash('sha256', $order->order_number), 0, 32);
        $gateway = array_replace($this->gateway($order), ['transaction_status' => 'refund']);
        $unrelated = $gateway + ['refunds' => [[
            'refund_key' => 'some-other-refund', 'refund_amount' => '500.00', 'bank_confirmed_at' => '2026-12-08 10:00:00',
        ]]];
        $confirmed = $gateway + ['refunds' => [[
            'refund_key' => $reference, 'refund_amount' => '500.00', 'bank_confirmed_at' => '2026-12-08 10:00:00',
        ]]];
        Mockery::mock('alias:Midtrans\Transaction')->shouldReceive('status')
            ->with($order->order_number)->twice()->andReturn((object) $unrelated, (object) $confirmed);
        $notification = [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '500.00',
            'signature_key' => hash('sha512', $order->order_number . '200500.00fake-signature-key'),
        ];

        $this->postJson('/midtrans/webhook', $notification)->assertOk();
        $this->assertSame('processing', $order->fresh()->refund_status);
        $this->postJson('/midtrans/webhook', $notification)->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'refund_status' => 'completed', 'refund_reference' => $reference]);
    }

    private function gateway(Order $order): array
    {
        return ['order_id' => $order->order_number, 'transaction_id' => 'GW-TEST', 'gross_amount' => '500.00',
            'currency' => 'IDR', 'transaction_status' => 'settlement', 'payment_type' => 'qris'];
    }

    public function test_registration_and_existing_buyer_profile_save_encrypted_refund_details(): void
    {
        $details = ['buyer_address' => 'Alamat pembeli tes', 'refund_bank' => 'Bank Tes',
            'refund_account_holder' => 'Nama Tes', 'refund_account_number' => '0012345678'];
        $this->post('/register', $details + [
            'name' => 'Nama Tes', 'email' => 'refund-buyer@example.invalid',
            'password' => 'PasswordTes123', 'password_confirmation' => 'PasswordTes123',
        ])->assertRedirect('/');
        $buyer = User::where('email', 'refund-buyer@example.invalid')->sole();
        $this->assertTrue($buyer->hasRefundAccount());
        $this->assertNotSame('0012345678', $buyer->getRawOriginal('refund_account_number'));
        $this->assertSame('user', $buyer->role);
        $this->actingAs($buyer)->get(route('profil'))->assertOk()->assertSee('Data pengembalian dana');
        $this->put(route('refund.account.update'), ['refund_account_number' => '0098765432'] + $details)->assertSessionHas('success');
        $this->assertSame('0098765432', $buyer->fresh()->refund_account_number);
    }

    private function paidCancelledOrder(string $method): Order
    {
        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'order_number' => 'TM-REFUND-TEST',
            'customer_name' => 'Pembeli Tes',
            'customer_phone' => '08000000',
            'customer_address' => 'Alamat Tes',
            'total' => 500,
            'payment_method' => $method,
            'status' => 'dibatalkan',
            'paid_at' => now(),
            'refund_status' => 'pending',
            'inventory_deducted' => false,
        ]);
        DB::table('midtrans_payments')->insert([
            'order_id' => $order->id, 'order_number' => $order->order_number,
            'gross_amount' => 500, 'transaction_status' => 'settlement', 'gateway_transaction_id' => 'GW-TEST',
            'paid_at' => now(),
        ]);

        return $order;
    }
}
