<?php

namespace Tests\Feature;

use App\Models\TaniAiConversation;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PDO;
use Tests\TestCase;

class TaniAiTest extends TestCase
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
