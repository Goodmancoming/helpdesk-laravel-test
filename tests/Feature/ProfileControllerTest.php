<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_profile(): void
    {
        $this->get(route('profile.show'))
            ->assertRedirect(route('login'));
    }

    public function test_profile_shows_only_the_users_contact_details_and_ticket_statistics(): void
    {
        $user = User::factory()->create(['phone_number' => null]);
        $staff = User::factory()->create(['role' => 'staff']);
        $otherUser = User::factory()->create();

        $openTicket = Ticket::factory()->for($user)->create(['status' => 'open']);
        $resolvedTicket = Ticket::factory()->for($user)->create(['status' => 'resolved']);
        $closedTicket = Ticket::factory()->for($user)->create(['status' => 'closed']);
        $otherUsersTicket = Ticket::factory()->for($otherUser)->create(['status' => 'open']);

        $openTicket->messages()->create([
            'user_id' => $staff->id,
            'body' => 'Tanggapan petugas.',
        ]);
        $closedTicket->messages()->create([
            'user_id' => $staff->id,
            'body' => 'Catatan internal.',
            'is_internal' => true,
        ]);
        $otherUsersTicket->messages()->create([
            'user_id' => $staff->id,
            'body' => 'Balasan untuk pengguna lain.',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('name="phone_number" type="tel" value=""', false)
            ->assertSee('aria-label="Total tiket: 3"', false)
            ->assertSee('aria-label="Tiket direspons petugas: 1"', false)
            ->assertSee('aria-label="Open: 1"', false)
            ->assertSee('aria-label="In progress: 0"', false)
            ->assertSee('aria-label="Waiting customer: 0"', false)
            ->assertSee('aria-label="Resolved: 1"', false)
            ->assertSee('aria-label="Closed: 1"', false)
            ->assertDontSee('Balasan untuk pengguna lain.');
    }

    public function test_user_can_update_their_email_and_phone_number(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.test',
            'phone_number' => null,
        ]);
        $phoneNumber = '+1234567890123456789';

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'email' => 'new@example.test',
                'phone_number' => $phoneNumber,
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new@example.test',
            'phone_number' => $phoneNumber,
        ]);
    }

    public function test_profile_rejects_duplicate_email_and_phone_numbers_over_twenty_characters(): void
    {
        $user = User::factory()->create([
            'email' => 'current@example.test',
            'phone_number' => '1234567890',
        ]);
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'email' => 'taken@example.test',
                'phone_number' => '123456789012345678901',
            ])
            ->assertSessionHasErrors(['email', 'phone_number']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'current@example.test',
            'phone_number' => '1234567890',
        ]);
    }

    public function test_profile_requires_a_phone_number_when_updating_contact_details(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.test',
            'phone_number' => null,
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'email' => $user->email,
                'phone_number' => '',
            ])
            ->assertSessionHasErrors(['phone_number']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone_number' => null,
        ]);
    }
}
