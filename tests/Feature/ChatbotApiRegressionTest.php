<?php

namespace Tests\Feature;

use App\Models\ChatbotLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotApiRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_api_rejects_missing_empty_and_overlong_messages(): void
    {
        $this->postJson(route('api.chatbot'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->postJson(route('api.chatbot'), ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->postJson(route('api.chatbot'), ['message' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('chatbot_logs', 0);
    }

    public function test_greeting_is_answered_and_logged_with_greeting_intent(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => 'Good morning!',
        ])->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('actions', []);

        $this->assertStringContainsString('QFlow Assistant', $response->json('reply'));
        $this->assertDatabaseHas('chatbot_logs', [
            'user_message' => 'Good morning!',
            'intent_type' => 'greeting',
            'review_status' => null,
            'matched_faq_id' => null,
        ]);
    }

    public function test_courtesy_message_returns_a_short_reply_without_quick_replies(): void
    {
        $this->postJson(route('api.chatbot'), [
            'message' => 'Daghang salamat!',
        ])->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('quick_replies', [])
            ->assertJsonPath('actions', []);

        $this->assertDatabaseHas('chatbot_logs', [
            'user_message' => 'Daghang salamat!',
            'intent_type' => 'courtesy',
            'review_status' => null,
        ]);
    }

    public function test_help_request_returns_the_assistance_menu(): void
    {
        $this->postJson(route('api.chatbot'), [
            'message' => 'What can you help me with?',
        ])->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('quick_replies.3.label', 'File a Ticket');

        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'help',
            'review_status' => null,
        ]);
    }

    public function test_guest_ticket_request_offers_sign_in_instead_of_ticket_form(): void
    {
        $this->postJson(route('api.chatbot'), [
            'message' => 'I want to file a ticket',
        ])->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('actions.0.label', 'Sign In')
            ->assertJsonPath('actions.0.url', route('login'));

        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'ticket_request',
            'review_status' => null,
        ]);
    }

    public function test_eligible_requester_can_be_directed_to_the_ticket_form(): void
    {
        foreach (['student', 'parent', 'alumni', 'teacher'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->postJson(route('api.chatbot'), [
                    'message' => 'I want to file a ticket',
                ])->assertOk()
                    ->assertJsonPath('matched', true)
                    ->assertJsonPath('actions.0.label', 'Open Ticket Form')
                    ->assertJsonPath('actions.0.url', route('tickets.create'));

            auth()->logout();
        }

        $this->assertSame(4, ChatbotLog::where('intent_type', 'ticket_request')->count());
    }

    public function test_staff_ticket_request_does_not_offer_requester_ticket_form(): void
    {
        $staff = User::factory()->create(['role' => 'records']);

        $this->actingAs($staff)
            ->postJson(route('api.chatbot'), [
                'message' => 'I want to file a ticket',
            ])->assertOk()
                ->assertJsonPath('matched', true)
                ->assertJsonPath('actions', [])
                ->assertJsonFragment([
                    'reply' => 'Ticket requests are available to student, parent, alumni, and teacher accounts. Staff may use their assigned dashboards to manage transactions.',
                ]);
    }

    public function test_office_contact_requests_use_the_official_office_directory(): void
    {
        $cases = [
            ['Contact Records phone number', '0995-794-4199'],
            ['Contact the Cashier office', '0961-884-1264'],
            ['Accounting contact number', '0955-199-3021'],
        ];

        foreach ($cases as [$message, $phone]) {
            $response = $this->postJson(route('api.chatbot'), [
                'message' => $message,
            ])->assertOk()
                ->assertJsonPath('matched', true)
                ->assertJsonPath('quick_replies.0.label', 'Records');

            $this->assertStringContainsString($phone, $response->json('reply'));
        }

        $this->assertSame(3, ChatbotLog::where('intent_type', 'office_contact')->count());
    }

    public function test_contact_request_without_an_office_prompts_for_clarification(): void
    {
        $this->postJson(route('api.chatbot'), [
            'message' => 'What is the office contact number?',
        ])->assertOk()
            ->assertJsonPath('matched', false)
            ->assertJsonPath('quick_replies.0.label', 'Records')
            ->assertJsonPath('quick_replies.1.label', 'Cashier')
            ->assertJsonPath('quick_replies.2.label', 'Accounting');

        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'office_contact_clarification',
            'review_status' => 'ambiguous',
        ]);
    }
}