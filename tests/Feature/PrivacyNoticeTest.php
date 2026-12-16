<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_notice_is_available_to_guests_and_discloses_retention_limitations(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Privacy Notice')
            ->assertSee('Information QFlow collects')
            ->assertSee('Retention and deletion')
            ->assertSee('does not provide an administrator-configurable')
            ->assertSee('Your privacy rights and requests');
    }

    public function test_privacy_notice_is_available_to_authenticated_users(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)
            ->get(route('privacy'))
            ->assertOk()
            ->assertSee('Privacy Notice');
    }

    public function test_registration_and_ticket_forms_link_to_the_privacy_notice(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('privacy'), false);

        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee(route('privacy'), false)
            ->assertSee('Include only details needed for this request.');
    }
}
