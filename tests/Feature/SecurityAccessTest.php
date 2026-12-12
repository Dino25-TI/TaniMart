<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SellerWithdrawal;
use App\Models\TaniAiConversation;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) $this->markTestSkipped('SQLite required');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'logging.default' => 'null']);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Storage::fake('local');
    }

    public function test_legacy_multi_seller_invoice_does_not_disclose_other_sellers_items_or_totals(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['role' => 'seller']);
        $other = User::factory()->create(['role' => 'seller']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order($buyer);
        $order->items()->create(['seller_id' => $seller->id, 'product_name' => 'Produk Toko Saya', 'quantity' => 1, 'price' => 1000, 'subtotal' => 1000]);
        $order->items()->create(['seller_id' => $other->id, 'product_name' => 'Produk Rahasia Toko Lain', 'quantity' => 1, 'price' => 2000, 'subtotal' => 2000]);
        $url = route('pesanan.invoice', $order);
        $this->actingAs($seller)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Produk Toko Saya')->assertDontSee('Produk Rahasia Toko Lain')
            ->assertViewHas('order', fn ($invoice) => $invoice->items->count() === 1 && (int) $invoice->total === 1000);
        $this->actingAs($buyer)->get($url)->assertOk()->assertSee('Produk Rahasia Toko Lain');
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Produk Rahasia Toko Lain');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->assertSame(3000, (int) $order->fresh()->total);
    }

    public function test_private_proofs_and_identity_document_enforce_access_for_every_role(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create(['role' => 'seller']);
        $admin = User::factory()->create(['role' => 'admin']);
        $outsider = User::factory()->create();
        $order = $this->order($buyer);
        $order->items()->create(['seller_id' => $seller->id, 'product_name' => 'Produk Tes', 'quantity' => 1, 'price' => 3000, 'subtotal' => 3000]);
        $order->update(['status' => 'dibatalkan', 'paid_at' => now(), 'refund_status' => 'completed',
            'refund_proof_path' => $this->proof('refund'), 'refund_proof_mime' => 'image/png',
            'delivery_proof_path' => $this->proof('delivery'), 'delivery_proof_mime' => 'image/png']);
        $order->complaint()->create(['reason' => 'Bukti privat', 'evidence_path' => $this->proof('complaint'), 'evidence_mime' => 'image/png']);
        $verification = $seller->sellerVerifications()->create(['legal_name' => 'Nama privat', 'address' => 'Alamat privat', 'bank_name' => 'Bank Tes',
            'account_holder' => 'Tes', 'account_number' => '0012345678', 'identity_path' => $this->proof('identity'), 'identity_mime' => 'image/png']);
        $withdrawal = SellerWithdrawal::create(['seller_id' => $seller->id, 'request_key' => (string) Str::uuid(), 'amount' => 100,
            'bank_name' => 'Bank Tes', 'account_holder' => 'Tes', 'account_number' => '0012345678', 'status' => 'completed',
            'is_sandbox' => true, 'proof_path' => $this->proof('withdrawal'), 'proof_mime' => 'image/png']);
        $cases = [
            [route('refund.proof', $order), [$buyer->id, $admin->id]],
            [route('withdrawals.proof', $withdrawal), [$seller->id, $admin->id]],
            [route('orders.resolution.proof', [$order, 'complaint']), [$buyer->id, $seller->id, $admin->id]],
            [route('orders.resolution.proof', [$order, 'delivery']), [$buyer->id, $seller->id, $admin->id]],
        ];
        foreach ($cases as [$url, $allowed]) {
            foreach ([$buyer, $seller, $admin, $outsider] as $actor) {
                $response = $this->actingAs($actor)->get($url);
                if (in_array($actor->id, $allowed)) $response->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Cache-Control', 'no-store, private');
                else $response->assertForbidden();
            }
        }
        $ktp = route('admin.sellers.document', $verification);
        $this->actingAs($seller)->get($ktp)->assertRedirect('/');
        $this->actingAs($outsider)->get($ktp)->assertRedirect('/');
        $this->actingAs($admin)->get($ktp)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        auth()->logout();
        foreach (array_column($cases, 0) as $url) $this->get($url)->assertRedirect(route('login'));
        $this->get($ktp)->assertRedirect(route('login'));
    }

    public function test_ai_attachment_is_owner_only_even_for_admin_and_other_sellers(): void
    {
        $owner = User::factory()->create();
        $conversation = TaniAiConversation::create(['user_id' => $owner->id, 'title' => 'Percakapan privat']);
        Storage::disk('local')->put('private/taniai/test.txt', 'Catatan kebun rahasia');
        $message = $conversation->messages()->create(['role' => 'user', 'content' => 'Analisis',
            'attachment' => ['path' => 'private/taniai/test.txt', 'mime' => 'text/plain', 'name' => 'test.txt']]);
        $url = route('konsultasi.lampiran', $message->id);
        $this->actingAs($owner)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        foreach (['user', 'seller', 'admin'] as $role) $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    private function order(User $buyer): Order
    {
        return Order::create(['user_id' => $buyer->id, 'order_number' => 'TM-SECURITY', 'customer_name' => 'Pembeli Tes',
            'customer_phone' => '08000000', 'customer_address' => 'Alamat Tes', 'total' => 3000, 'status' => 'selesai', 'payment_method' => 'Transfer Bank']);
    }

    private function proof(string $name): string
    {
        $path = 'private/security/' . $name . '.enc';
        Storage::disk('local')->put($path, Crypt::encryptString('private-test-image'));
        return $path;
    }
}
