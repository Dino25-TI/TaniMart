<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Mockery;
use PDO;
use Tests\TestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MidtransWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('The pdo_sqlite extension is required.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'midtrans.server_key' => 'test-server',
            'midtrans.client_key' => 'test-client',
            'midtrans.signature_secret_key' => 'test-signature',
            'midtrans.is_production' => false,
        ]);

        DB::statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, order_number TEXT, total DECIMAL,
            status TEXT, payment_method TEXT, paid_at TEXT, inventory_deducted INTEGER,
            updated_at TEXT, cancellation_reason TEXT, refund_status TEXT, user_id INTEGER)');
        DB::statement('CREATE TABLE midtrans_payments (order_id INTEGER PRIMARY KEY, transaction_status TEXT,
            gateway_transaction_id TEXT, paid_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE products (id INTEGER PRIMARY KEY, stock INTEGER, updated_at TEXT)');
        DB::statement('CREATE TABLE order_items (id INTEGER PRIMARY KEY, order_id INTEGER, product_id INTEGER, quantity INTEGER)');

        DB::table('orders')->insert([
            'id' => 1,
            'order_number' => 'TM-TEST',
            'total' => 500,
            'status' => 'belum_bayar',
            'payment_method' => 'Transfer Bank',
            'inventory_deducted' => 1,
            'user_id' => 1,
        ]);
        DB::table('midtrans_payments')->insert(['order_id' => 1, 'transaction_status' => 'pending']);
        DB::table('products')->insert(['id' => 1, 'stock' => 19]);
        DB::table('order_items')->insert(['order_id' => 1, 'product_id' => 1, 'quantity' => 1]);
    }

    public function test_settlement_webhook_preserves_stock_and_payment_time_on_replay(): void
    {
        $lateStatuses = ['pending', 'expire', 'cancel', 'deny'];
        $this->fakeGatewayStatuses('settlement', 'settlement', ...$lateStatuses);

        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();
        $paidAt = DB::table('orders')->value('paid_at');
        $gatewayPaidAt = DB::table('midtrans_payments')->value('paid_at');
        $this->assertNotNull($paidAt);
        $this->assertNotNull($gatewayPaidAt);

        $this->travel(1)->minutes();
        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();
        for ($index = 0; $index < count($lateStatuses); $index++) {
            $this->postJson('/midtrans/webhook', $this->notification())
                ->assertOk()
                ->assertJsonPath('status', 'settlement');
        }

        $this->assertDatabaseHas('orders', ['id' => 1, 'status' => 'dikemas', 'paid_at' => $paidAt, 'inventory_deducted' => 1]);
        $this->assertDatabaseHas('midtrans_payments', ['order_id' => 1, 'transaction_status' => 'settlement', 'paid_at' => $gatewayPaidAt]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 19]);
    }

    public function test_expire_webhook_restores_stock_only_once(): void
    {
        $this->fakeGatewayStatuses('expire', 'expire', 'pending');

        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 20]);
        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();
        $this->postJson('/midtrans/webhook', $this->notification())->assertOk()->assertJsonPath('status', 'expire');

        $this->assertDatabaseHas('orders', ['id' => 1, 'status' => 'dibatalkan', 'paid_at' => null, 'inventory_deducted' => 0]);
        $this->assertDatabaseHas('midtrans_payments', ['order_id' => 1, 'transaction_status' => 'expire', 'paid_at' => null]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 20]);
    }

    public function test_invalid_signature_never_queries_midtrans_or_changes_stock(): void
    {
        Mockery::mock('alias:Midtrans\Transaction')->shouldNotReceive('status');

        $notification = $this->notification();
        $notification['signature_key'] = 'invalid';
        $this->postJson('/midtrans/webhook', $notification)->assertForbidden();

        $this->assertDatabaseHas('orders', ['id' => 1, 'status' => 'belum_bayar', 'paid_at' => null]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 19]);
    }

    public function test_another_buyer_cannot_prepare_payment_or_check_its_status(): void
    {
        Mockery::mock('alias:Midtrans\Transaction')->shouldNotReceive('status');
        $buyer = new User();
        $buyer->id = 2;

        $this->actingAs($buyer);
        $this->get('/pesanan/1/midtrans')->assertForbidden();
        $this->post('/pesanan/1/midtrans/prepare')->assertForbidden();
        $this->post('/pesanan/1/midtrans/check')->assertForbidden();
    }

    public function test_payment_after_cancellation_marks_refund_pending_without_restoring_reservation(): void
    {
        config(['logging.default' => 'null']);
        $this->fakeGatewayStatuses('expire', 'settlement');

        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();
        $this->postJson('/midtrans/webhook', $this->notification())->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => 1,
            'status' => 'dibatalkan',
            'refund_status' => 'pending',
            'inventory_deducted' => 0,
        ]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock' => 20]);
    }

    private function fakeGatewayStatuses(string ...$statuses): void
    {
        $responses = array_map(static fn (string $status) => (object) [
            'order_id' => 'TM-TEST',
            'gross_amount' => '500.00',
            'transaction_status' => $status,
        ], $statuses);

        Mockery::mock('alias:Midtrans\Transaction')->shouldReceive('status')
            ->with('TM-TEST')->times(count($responses))->andReturn(...$responses);
    }

    private function notification(): array
    {
        return [
            'order_id' => 'TM-TEST',
            'status_code' => '200',
            'gross_amount' => '500.00',
            'signature_key' => hash('sha512', 'TM-TEST200500.00test-signature'),
        ];
    }
}
