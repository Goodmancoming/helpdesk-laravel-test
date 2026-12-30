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
            'phone_number' => '+628123456789',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'staff',
        ])->assertRedirect(route('tickets.index'));

        $user = User::where('email', 'ayu@example.test')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertSame('+628123456789', $user->phone_number);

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

    public function test_public_registration_requires_a_phone_number(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ayu User',
            'email' => 'ayu@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertSessionHasErrors(['phone_number']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_attach_a_document_to_a_manually_created_ticket(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('tickets.store'), [
            'subject' => 'Tagihan perlu diperiksa',
            'description' => 'Saya melampirkan bukti pembayaran.',
            'category' => 'billing',
            'priority' => 'normal',
            'document' => UploadedFile::fake()->createWithContent('bukti.txt', 'Rincian pembayaran.'),
        ]);

        $ticket = Ticket::where('subject', 'Tagihan perlu diperiksa')->firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));

        $document = ProcessedDocument::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($user->id, $document->user_id);
        $this->assertSame('bukti.txt', $document->original_name);
        $this->assertSame('uploaded', $document->status);
        Storage::disk('local')->assertExists($document->path);

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Dokumen terlampir')
            ->assertSee('bukti.txt')
            ->assertSee(route('documents.download', $document));

        $this->get(route('documents.download', $document))->assertOk();
        $this->get(route('documents.index'))
            ->assertOk()
            ->assertDontSee('bukti.txt');
    }

    public function test_manual_ticket_rejects_an_unsupported_document_without_creating_a_ticket(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('tickets.store'), [
            'subject' => 'Tagihan perlu diperiksa',
            'description' => 'Saya melampirkan file.',
            'category' => 'billing',
            'priority' => 'normal',
            'document' => UploadedFile::fake()->createWithContent('malware.php', '<?php echo "no";'),
        ])->assertSessionHasErrors([
            'document' => trans('validation.mimes', [
                'attribute' => 'document',
                'values' => 'pdf, png, jpg, jpeg, txt',
            ]),
        ]);

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('processed_documents', 0);
    }

    public function test_ticket_image_attachments_render_and_stream_inline(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);
        $document = ProcessedDocument::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'original_name' => 'screenshot.png',
            'path' => 'documents/'.$user->id.'/screenshot.png',
            'mime_type' => 'image/png',
        ]);
        Storage::disk('local')->put($document->path, 'image bytes');

        $response = $this->actingAs($user)->get(route('documents.preview', $document));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee(route('documents.preview', $document), false)
            ->assertSee('alt="Lampiran: screenshot.png"', false);
    }

    public function test_ticket_image_preview_is_not_available_to_another_user(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
        $document = ProcessedDocument::factory()->create([
            'user_id' => $owner->id,
            'ticket_id' => $ticket->id,
            'mime_type' => 'image/jpeg',
        ]);
        Storage::disk('local')->put($document->path, 'image bytes');

        $this->actingAs($otherUser)
            ->get(route('documents.preview', $document))
            ->assertNotFound();
    }

    public function test_ticket_non_image_attachments_cannot_be_previewed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $user->id]);
        $document = ProcessedDocument::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'mime_type' => 'text/plain',
        ]);
        Storage::disk('local')->put($document->path, 'text content');

        $this->actingAs($user)
            ->get(route('documents.preview', $document))
            ->assertNotFound();

        $response = $this->get(route('documents.download', $document));
        $response->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $response->headers->get('Content-Disposition'));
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
            ->assertSee('Tiket aktif')
            ->assertSee(route('dashboard.home'), false)
            ->assertSee(route('documents.review'), false);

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

    public function test_staff_dashboard_shows_ticket_status_and_claimed_pie_charts(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        Ticket::factory()->createMany([
            ['status' => 'open', 'assigned_to_id' => $staff->id],
            ['status' => 'open'],
            ['status' => 'in_progress', 'assigned_to_id' => $staff->id],
            ['status' => 'waiting_customer'],
            ['status' => 'resolved'],
            ['status' => 'closed'],
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard.home'));

        $response->assertOk()
            ->assertSee('Tiket berdasarkan status')
            ->assertSee('Tiket berdasarkan penugasan')
            ->assertSee('Open')
            ->assertSee('In progress')
            ->assertSee('Waiting customer')
            ->assertSee('Resolved')
            ->assertSee('Closed')
            ->assertSee('Sudah diklaim')
            ->assertSee('Belum diklaim')
            ->assertSee('style="background: conic-gradient(#f59e0b 0.00deg 120.00deg, #3176d1 120.00deg 180.00deg, #62738f 180.00deg 240.00deg, #159369 240.00deg 300.00deg, #9aa3b2 300.00deg 360.00deg)"', false)
            ->assertSee('style="background: conic-gradient(#3176d1 0.00deg 120.00deg, #9aa3b2 120.00deg 360.00deg)"', false);
    }

    public function test_staff_dashboard_displays_empty_pie_charts_when_no_tickets_exist(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('dashboard.home'))
            ->assertOk()
            ->assertSee('style="background: #edf0f4"', false)
            ->assertSee('Open')
            ->assertSee('In progress')
            ->assertSee('Waiting customer')
            ->assertSee('Resolved')
            ->assertSee('Closed')
            ->assertSee('Sudah diklaim')
            ->assertSee('Belum diklaim');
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

    public function test_user_can_start_a_fresh_chat_without_deleting_previous_messages(): void
    {
        $user = User::factory()->create();
        $previousConversation = HelpdeskConversation::factory()->create([
            'user_id' => $user->id,
            'title' => 'Chat sebelumnya',
        ]);
        $previousMessage = $previousConversation->messages()->create([
            'role' => 'user',
            'content' => 'Pesan dari percakapan sebelumnya.',
        ]);

        $this->actingAs($user)
            ->post(route('chat.store'))
            ->assertRedirect(route('chat.index'));

        $newConversation = $user->helpdeskConversations()
            ->where('id', '!=', $previousConversation->id)
            ->firstOrFail();

        $this->assertSame('Percakapan baru', $newConversation->title);
        $this->assertDatabaseHas('helpdesk_messages', [
            'id' => $previousMessage->id,
            'content' => 'Pesan dari percakapan sebelumnya.',
        ]);

        $this->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Chat baru')
            ->assertSee('Chat sebelumnya')
            ->assertSee(route('chat.show', $previousConversation), false)
            ->assertSee(route('chat.send', $newConversation), false)
            ->assertDontSee('Pesan dari percakapan sebelumnya.');

        $this->get(route('chat.show', $previousConversation))
            ->assertOk()
            ->assertSee('Pesan dari percakapan sebelumnya.');
    }

    public function test_user_cannot_view_another_users_chat_history(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $conversation = HelpdeskConversation::factory()->create([
            'user_id' => $owner->id,
            'title' => 'Percakapan privat',
        ]);

        $this->actingAs($otherUser)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertDontSee('Percakapan privat')
            ->assertDontSee(route('chat.show', $conversation), false);

        $this->get(route('chat.show', $conversation))->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_when_starting_a_chat(): void
    {
        $this->post(route('chat.store'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('helpdesk_conversations', 0);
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
            ->assertSee('Tiket saya')
            ->assertSee(route('tickets.index'), false)
            ->assertDontSee(route('dashboard.home'), false)
            ->assertDontSee(route('documents.review'), false);

        $this->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="document"', false);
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

    public function test_chat_accepts_a_document_and_uses_its_analysis_in_the_reply(): void
    {
        config()->set('services.gemini.api_key', 'test-key');
        Storage::fake('local');
        Http::fake([
            '*generateContent*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Dokumen berisi instruksi reset kata sandi.']]],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Saya telah membaca dokumen tersebut.']]],
                    ]],
                ]),
        ]);

        $conversation = HelpdeskConversation::factory()->create();

        $this->actingAs($conversation->user)
            ->post(route('chat.send', $conversation), [
                'document' => UploadedFile::fake()->createWithContent('panduan.txt', 'Informasi reset kata sandi.'),
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'Saya telah membaca dokumen tersebut.');

        $document = ProcessedDocument::where('helpdesk_conversation_id', $conversation->id)->firstOrFail();
        $this->assertSame('processed', $document->status);
        $this->assertSame('Dokumen berisi instruksi reset kata sandi.', $document->analysis);
        Storage::disk('local')->assertExists($document->path);

        $this->assertDatabaseHas('helpdesk_messages', [
            'helpdesk_conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => '[Dokumen dilampirkan: panduan.txt]',
        ]);

        Http::assertSent(fn ($request): bool => str_contains(
            json_encode($request->data()),
            'Dokumen berisi instruksi reset kata sandi.',
        ));
    }

    public function test_chat_retries_document_analysis_after_a_temporary_gemini_error(): void
    {
        config()->set('services.gemini.api_key', 'test-key');
        Storage::fake('local');
        Http::fake([
            '*generateContent*' => Http::sequence()
                ->push(['error' => ['message' => 'The model is overloaded.']], 503)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Dokumen berhasil dibaca.']]],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Saya sudah membaca dokumen tersebut.']]],
                    ]],
                ]),
        ]);

        $conversation = HelpdeskConversation::factory()->create();

        $this->actingAs($conversation->user)
            ->post(route('chat.send', $conversation), [
                'document' => UploadedFile::fake()->createWithContent('panduan.txt', 'Informasi layanan.'),
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'Saya sudah membaca dokumen tersebut.');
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
