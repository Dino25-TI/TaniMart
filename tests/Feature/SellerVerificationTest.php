<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SellerVerification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

class SellerVerificationTest extends TestCase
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
        Storage::fake('local');
    }

    public function test_approval_allows_a_buyer_to_publish_products(): void
    {
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $show = route('seller.verification.show');

        $this->get($show)->assertRedirect(route('login'));
        $this->actingAs($buyer)->get($show)->assertOk()->assertSee('Foto KTP');
        $this->get(route('products.create'))->assertRedirect($show);
        $this->post(route('products.store'), $this->productInput())->assertRedirect($show);
        $this->assertDatabaseCount('products', 0);

        $this->post(route('seller.verification.store'), $this->application())->assertRedirect($show);
        $verification = SellerVerification::sole();
        $this->get($show)->assertOk()->assertSee('Menunggu peninjauan');
        $this->post(route('seller.verification.store'), $this->application())->assertSessionHasErrors('identity_document');
        $this->assertDatabaseCount('seller_verifications', 1);

        $this->get(route('admin.sellers.document', $verification))->assertRedirect('/');
        $this->post(route('admin.sellers.review', $verification), ['status' => 'approved'])->assertRedirect('/');
        $this->get(route('products.create'))->assertRedirect($show);
        $this->assertSame('user', $buyer->fresh()->role);
        $this->assertNotSame('0012345678', $verification->getRawOriginal('account_number'));
        $this->assertNotSame('Alamat lengkap tes', $verification->getRawOriginal('address'));
        $this->assertSame($this->identityBytes(), Crypt::decryptString(Storage::disk('local')->get($verification->identity_path)));

        $this->actingAs($admin)->get(route('admin.sellers.index'))->assertOk()->assertSee($buyer->email)->assertDontSee('0012345678');
        $this->get(route('admin.sellers.show', $verification))->assertOk()->assertSee('0012345678');
        $this->get(route('admin.sellers.document', $verification))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertContent($this->identityBytes());
        $this->post(route('admin.sellers.review', $verification), ['status' => 'approved'])->assertSessionHas('success');
        $this->post(route('admin.sellers.review', $verification), ['status' => 'rejected', 'review_note' => 'Tes'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('seller_verifications', ['id' => $verification->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->assertSame('seller', $buyer->fresh()->role);
        $this->actingAs($buyer->fresh())->get(route('products.create'))->assertOk();
        $this->post(route('products.store'), $this->productInput())->assertRedirect(route('products.my'));
        $this->assertDatabaseHas('products', ['user_id' => $buyer->id, 'name' => 'Produk verifikasi tes']);
    }

    public function test_rejection_requires_a_reason_and_allows_a_new_application(): void
    {
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($buyer)->post(route('seller.verification.store'), $this->application())->assertRedirect();
        $first = SellerVerification::sole();
        $review = route('admin.sellers.review', $first);

        $this->actingAs($admin)->post($review, ['status' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->post($review, ['status' => 'rejected', 'review_note' => 'Foto KTP tidak terbaca.'])->assertSessionHas('success');

        $this->actingAs($buyer->fresh())->get(route('seller.verification.show'))->assertOk()->assertSee('Foto KTP tidak terbaca.');
        $this->get(route('products.create'))->assertRedirect(route('seller.verification.show'));
        $this->post(route('seller.verification.store'), $this->application())->assertRedirect();
        $this->assertDatabaseCount('seller_verifications', 2);
        $this->assertDatabaseHas('seller_verifications', ['id' => $first->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('seller_verifications', ['user_id' => $buyer->id, 'status' => 'pending']);
    }

    public function test_existing_listings_remain_visible_but_an_unverified_account_cannot_reactivate_them(): void
    {
        $owner = User::factory()->create();
        $product = Product::create([
            'user_id' => $owner->id, 'name' => 'Produk lama', 'slug' => 'produk-lama-verifikasi',
            'status' => 'tersedia', 'price' => 1000, 'stock' => 4,
        ]);
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Produk lama');
        $this->actingAs($owner)->post(route('products.toggle-status', $product))->assertSessionHas('success');
        $this->post(route('products.toggle-status', $product))->assertRedirect(route('seller.verification.show'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'habis']);
    }

    private function application(): array
    {
        return [
            'legal_name' => 'Nama penjual tes',
            'seller_address' => 'Alamat lengkap tes',
            'bank_name' => 'Bank Tes',
            'account_holder' => 'Nama penjual tes',
            'account_number' => '0012345678',
            'identity_document' => UploadedFile::fake()->createWithContent('identitas.png', $this->identityBytes()),
        ];
    }

    private function identityBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aRKkAAAAASUVORK5CYII=');
    }

    private function productInput(): array
    {
        return [
            'name' => 'Produk verifikasi tes', 'category' => 'Bibit Tanaman', 'price' => 500,
            'stock' => 1, 'unit' => 'pcs', 'location' => 'Lokasi tes',
        ];
    }
}
