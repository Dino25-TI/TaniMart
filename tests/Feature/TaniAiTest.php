<?php

namespace Tests\Feature;

use App\Models\TaniAiConversation;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use PDO;
use Tests\TestCase;

class TaniAiTest extends TestCase
{
    public function test_image_attachment_is_sent_to_gemini_and_only_owner_can_access_or_delete_it(): void
    {
        Storage::fake('local');
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Daun terlihat menguning.']]]]],
        ])]);
        $owner = User::factory()->create();
        $file = UploadedFile::fake()->image('daun.png');
        $this->actingAs($owner)->post(route('konsultasi.tanya'), ['lampiran' => $file])->assertRedirect();
        $conversation = TaniAiConversation::sole();
        $message = $conversation->messages()->where('role', 'user')->sole();
        Storage::disk('local')->assertExists($message->attachment['path']);
        Http::assertSent(fn (Request $request) => data_get($request->data(), 'contents.0.parts.1.inline_data.mime_type') === 'image/png'
            && base64_decode(data_get($request->data(), 'contents.0.parts.1.inline_data.data')) === file_get_contents($file->getRealPath()));
        $url = route('konsultasi.lampiran', $message->id);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('konsultasi', ['percakapan' => $conversation->id]))->assertOk()->assertSee('daun.png');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($owner)->delete(route('konsultasi.riwayat.hapus', $conversation))->assertRedirect();
        Storage::disk('local')->assertMissing($message->attachment['path']);
    }

    public function test_invalid_oversized_and_guest_attachments_are_rejected(): void
    {
        Storage::fake('local');
        Http::fake();
        $this->post(route('konsultasi.tanya'), ['lampiran' => UploadedFile::fake()->createWithContent('catatan.txt', 'Catatan kebun')])
            ->assertSessionHasErrors('lampiran');
        $this->actingAs(User::factory()->create());
        foreach ([UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
            UploadedFile::fake()->createWithContent('script.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('script.php', UploadedFile::fake()->image('daun.png')->get())] as $file) {
            $this->post(route('konsultasi.tanya'), ['lampiran' => $file])->assertSessionHasErrors('lampiran');
        }
        Http::assertNothingSent();
        $this->assertDatabaseCount('tani_ai_messages', 0);
    }

    public function test_pdf_and_text_documents_are_forwarded_with_their_actual_mime_type(): void
    {
        Storage::fake('local');
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Berikut ringkasan catatan kebun.']]]]],
        ])]);
        $this->actingAs(User::factory()->create());
        foreach ([['catatan.txt', 'text/plain', 'Catatan penyiraman kebun'],
            ['catatan.pdf', 'application/pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"]] as [$name, $mime, $bytes]) {
            $this->post(route('konsultasi.tanya'), [
                'pertanyaan' => 'Ringkas catatan ini',
                'lampiran' => UploadedFile::fake()->createWithContent($name, $bytes),
            ])->assertSessionHasNoErrors()->assertRedirect();
            Http::assertSent(fn (Request $request) => collect(data_get($request->data(), 'contents.0.parts'))->contains(
                fn ($part) => data_get($part, 'inline_data.mime_type') === $mime && base64_decode(data_get($part, 'inline_data.data', '')) === $bytes));
        }
        $this->assertDatabaseCount('tani_ai_messages', 4);
    }

    public function test_failed_attachment_analysis_does_not_save_a_fake_local_answer_or_file(): void
    {
        Storage::fake('local');
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $this->actingAs(User::factory()->create())->post(route('konsultasi.tanya'), [
            'lampiran' => UploadedFile::fake()->createWithContent('kebun.txt', 'Daun tanaman menguning'),
        ])->assertSessionHasErrors('lampiran');
        $this->assertDatabaseCount('tani_ai_messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_platform_guidance_uses_current_rules_and_fallback_greetings_do_not_sell_random_products(): void
    {
        Http::fake();
        foreach ([['Cara buka toko?', 'foto KTP'], ['Bagaimana refund?', 'pending'], ['Cara tarik saldo penjual?', 'transfer manual'],
            ['Bisa bayar COD?', 'tidak menyediakan COD']] as [$question, $answer]) {
            $this->post(route('konsultasi.tanya'), ['pertanyaan' => $question])->assertRedirect();
            $this->get(route('konsultasi'))->assertOk()->assertSee($answer);
        }
        Http::assertNothingSent();
        config(['services.gemini.key' => '']);
        \App\Models\Product::create(['name' => 'Produk Acak Uji', 'slug' => 'produk-acak-uji', 'price' => 500, 'stock' => 10, 'status' => 'tersedia']);
        $this->post(route('konsultasi.reset'));
        $this->post(route('konsultasi.tanya'), ['pertanyaan' => 'Halo'])->assertSessionHas('ai_notice');
        $this->get(route('konsultasi'))->assertOk()->assertDontSee('/produk/produk-acak-uji', false);
    }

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
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'test-model',
            'logging.default' => 'null',
        ]);
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Http::preventStrayRequests();
    }

    public function test_gemini_answer_and_follow_up_are_saved_and_reopened(): void
    {
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Siram tanah secukupnya.']]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Sirami pada pagi hari.']]]]]])]);
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post(route('konsultasi.tanya'), ['pertanyaan' => 'Cara menyiram cabai?'])->assertRedirect();
        $conversation = TaniAiConversation::sole();
        $url = route('konsultasi', ['percakapan' => $conversation->id]);
        $this->get($url)->assertOk()->assertSee('Siram tanah secukupnya.');
        $this->post(route('konsultasi.tanya'), [
            'conversation_id' => $conversation->id,
            'pertanyaan' => 'Kapan menyiramnya?',
        ])->assertRedirect($url);

        Http::assertSent(static fn (Request $request) => $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && !str_contains($request->url(), 'test-gemini-key')
            && data_get($request->data(), 'contents.0.parts.0.text') === 'Cara menyiram cabai?'
            && data_get($request->data(), 'contents.1.parts.0.text') === 'Siram tanah secukupnya.'
            && data_get($request->data(), 'contents.2.parts.0.text') === 'Kapan menyiramnya?');
        Http::assertSentCount(2);
        $this->assertDatabaseHas('tani_ai_conversations', ['id' => $conversation->id, 'user_id' => $buyer->id]);
        $this->assertDatabaseCount('tani_ai_messages', 4);
        $this->get($url)->assertOk()->assertSee('Sirami pada pagi hari.');
    }

    public function test_history_is_private_and_the_owner_can_reset_or_delete_it(): void
    {
        Http::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $conversation = TaniAiConversation::create(['user_id' => $owner->id, 'title' => 'Riwayat privat tes']);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Pesan privat tes']);
        $url = route('konsultasi', ['percakapan' => $conversation->id]);
        $delete = route('konsultasi.riwayat.hapus', $conversation);

        $this->actingAs($other)->get($url)->assertOk()->assertDontSee('Riwayat privat tes')->assertDontSee('Pesan privat tes');
        $this->post(route('konsultasi.tanya'), [
            'conversation_id' => $conversation->id,
            'pertanyaan' => 'Lanjutkan percakapan',
        ])->assertNotFound();
        $this->delete($delete)->assertNotFound();
        Http::assertNothingSent();

        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Pesan privat tes');
        $this->post(route('konsultasi.reset'))->assertRedirect(route('konsultasi'))
            ->assertSessionMissing('taniai_active_conversation_id');
        $this->assertDatabaseCount('tani_ai_messages', 1);
        $this->delete($delete)->assertRedirect(route('konsultasi'));
        $this->assertDatabaseCount('tani_ai_conversations', 0);
        $this->assertDatabaseCount('tani_ai_messages', 0);
    }

    public function test_guest_gets_a_local_answer_when_gemini_is_unavailable(): void
    {
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([], 503)]);

        $this->post(route('konsultasi.tanya'), ['pertanyaan' => 'Bagaimana cara menyiram cabai?'])
            ->assertRedirect(route('konsultasi'))->assertSessionHas('taniai_riwayat', static fn (array $messages) =>
                count($messages) === 2 && $messages[1]['role'] === 'assistant' && trim($messages[1]['content']) !== '');
        Http::assertSent(static fn (Request $request) => str_contains($request->url(), '/models/gemini-2.5-flash:'));
        $this->get(route('konsultasi'))->assertOk()->assertSee('Bagaimana cara menyiram cabai?');
        $this->assertDatabaseCount('tani_ai_messages', 0);
    }
}
