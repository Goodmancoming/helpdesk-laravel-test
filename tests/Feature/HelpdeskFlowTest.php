<?php

namespace Tests\Feature;

use App\Models\HelpdeskConversation;
use App\Models\ProcessedDocument;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_a_user_and_manual_ticket(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ayu User',
            'email' => 'ayu@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'staff',
        ])->assertRedirect(route('tickets.index'));

        $user = User::where('email', 'ayu@example.test')->firstOrFail();
        $this->assertSame('user', $user->role);

        $this->actingAs($user)->post(route('tickets.store'), [
            'subject' => 'Tidak bisa masuk',
            'description' => 'Aplikasi menolak login saya.',
            'category' => 'access',
            'priority' => 'normal',
            'user_id' => 999,
            'status' => 'resolved',
        ])->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'subject' => 'Tidak bisa masuk',
            'status' => 'open',
        ]);
    }

    public function test_user_cannot_view_another_users_ticket_or_staff_dashboard(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($owner)
            ->get(route('tickets.show', $ticket))
            ->assertNotFound();

        $this->get(route('dashboard.home'))->assertForbidden();
    }

    public function test_staff_can_claim_and_update_a_ticket(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $ticket = Ticket::factory()->create();

        $this->actingAs($staff)
            ->get(route('dashboard.home'))
            ->assertOk()
            ->assertSee('Tiket aktif');

        $this->post(route('tickets.claim', $ticket))
            ->assertRedirect();

        $this->patch(route('tickets.status', $ticket), ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'assigned_to_id' => $staff->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_chatbot_uses_gemini_and_persists_the_reply(): void
    {
        config()->set('services.gemini.api_key', 'test-key');
        $conversation = HelpdeskConversation::factory()->create();
        Http::fake([
            '*generateContent*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Silakan coba masuk kembali.']]],
                ]],
            ]),
        ]);

        $this->actingAs($conversation->user)
            ->postJson(route('chat.send', $conversation), ['message' => 'Saya tidak bisa masuk'])
            ->assertOk()
            ->assertJsonPath('reply', 'Silakan coba masuk kembali.');

        $this->assertDatabaseHas('helpdesk_messages', [
            'helpdesk_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Silakan coba masuk kembali.',
        ]);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'generateContent'));
    }

    public function test_chat_conversation_can_be_converted_into_a_ticket(): void
    {
        $user = User::factory()->create();
        $conversation = HelpdeskConversation::factory()->create(['user_id' => $user->id]);
        $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Akun saya tidak dapat masuk.',
        ]);

        $this->actingAs($user)
            ->post(route('chat.ticket', $conversation), [
                'subject' => 'Kendala masuk akun',
                'category' => 'account',
                'priority' => 'normal',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'subject' => 'Kendala masuk akun',
            'description' => 'Pengguna: Akun saya tidak dapat masuk.',
        ]);
    }

    public function test_customer_helpdesk_pages_render(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Tiket saya');

        $this->get(route('tickets.create'))->assertOk();
        $this->get(route('chat.index'))->assertOk();
        $this->get(route('documents.index'))->assertOk();
    }

    public function test_authenticated_users_are_redirected_to_their_role_home(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('tickets.index'));

        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)
            ->get(route('register'))
            ->assertRedirect(route('dashboard.home'));
    }

    public function test_document_agent_analyzes_an_upload_stored_on_private_disk(): void
    {
        config()->set('services.gemini.api_key', 'test-key');
        Storage::fake('local');
        Http::fake([
            '*generateContent*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Ringkasan dokumen untuk diverifikasi.']]],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('documents.store'), [
                'document' => UploadedFile::fake()->createWithContent('catatan.txt', 'Informasi layanan.'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $document = ProcessedDocument::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('processed', $document->status);
        $this->assertSame('Ringkasan dokumen untuk diverifikasi.', $document->analysis);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_staff_can_review_a_document_and_only_its_owner_or_staff_can_download_it(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $document = ProcessedDocument::factory()->create([
            'user_id' => $owner->id,
            'original_name' => 'nota.pdf',
            'path' => 'documents/'.$owner->id.'/nota.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put($document->path, 'private document bytes');

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('documents.download', $document))
            ->assertNotFound();

        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)
            ->get(route('documents.review'))
            ->assertOk()
            ->assertSee('nota.pdf');

        $this->patch(route('documents.review.update', $document), [
            'review_status' => 'verified',
            'staff_review_note' => 'Informasi sudah diperiksa.',
        ])->assertRedirect();

        $this->assertDatabaseHas('processed_documents', [
            'id' => $document->id,
            'review_status' => 'verified',
            'reviewed_by_id' => $staff->id,
            'staff_review_note' => 'Informasi sudah diperiksa.',
        ]);

        $this->actingAs($owner)
            ->get(route('documents.download', $document))
            ->assertOk();
    }
}
