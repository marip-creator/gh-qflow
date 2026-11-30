<?php

namespace Tests\Feature;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use Database\Seeders\ChatbotFaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChatbotFaqSeeder::class);
    }

    public function test_it_matches_a_natural_transcript_price_question(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => "What's the price of my transcript?",
        ])->assertOk();

        $response->assertJsonPath('matched', true);
        $this->assertDatabaseHas('chatbot_logs', [
            'user_message' => "What's the price of my transcript?",
            'intent_type' => 'faq',
            'review_status' => null,
        ]);
    }

    public function test_office_hours_are_answered_from_the_office_directory(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => 'What time does the Records office close?',
        ])->assertOk();

        $response->assertJsonPath('matched', true);
        $response->assertJsonFragment(['reply' => "Records / Registrar working hours:\nMonday to Friday: 8:00 AM to 5:00 PM\nSaturday: 8:00 AM to 12:00 PM\nSunday: Closed\n\nSchedules may change during holidays or special announcements."]);
        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'office_hours',
            'review_status' => null,
        ]);
    }

    public function test_compound_questions_offer_a_choice_instead_of_combining_answers(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => 'How much is the TOR and where can I pay?',
        ])->assertOk();

        $response->assertJsonPath('matched', false);
        $response->assertJsonPath('quick_replies.0.message', 'How much is a TOR?');
        $response->assertJsonPath('quick_replies.1.message', 'How long does payment processing take?');
        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'compound_clarification',
            'review_status' => 'ambiguous',
        ]);
    }

    public function test_compound_choice_order_follows_the_order_topics_are_mentioned(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => 'Where can I pay and how much is the TOR?',
        ])->assertOk();

        $response->assertJsonPath('matched', false);
        $response->assertJsonPath('quick_replies.0.message', 'How long does payment processing take?');
        $response->assertJsonPath('quick_replies.1.message', 'How much is a TOR?');
        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'compound_clarification',
            'review_status' => 'ambiguous',
        ]);
    }

    public function test_broad_requests_are_clarified_with_quick_replies_not_logged_as_unanswered(): void
    {
        $response = $this->postJson(route('api.chatbot'), [
            'message' => 'I need a document.',
        ])->assertOk();

        $response->assertJsonPath('matched', false);
        $response->assertJsonPath('quick_replies.0.label', 'TOR Fees');
        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'broad_clarification',
            'review_status' => 'ambiguous',
        ]);
    }

    public function test_genuinely_unanswered_questions_remain_pending_for_faq_review(): void
    {
        $this->postJson(route('api.chatbot'), [
            'message' => 'Can I apply for a scholarship through QFlow?',
        ])->assertOk();

        $this->assertDatabaseHas('chatbot_logs', [
            'intent_type' => 'unanswered',
            'review_status' => 'pending',
        ]);
    }
}