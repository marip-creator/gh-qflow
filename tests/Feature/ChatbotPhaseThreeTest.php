<?php

namespace Tests\Feature;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\User;
use Database\Seeders\ChatbotFaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotPhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChatbotFaqSeeder::class);
    }

    public function test_admin_can_open_chatbot_analytics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics'))
            ->assertOk()
            ->assertSee('Chatbot Analytics')
            ->assertSee('FAQ resolution rate')
            ->assertSee('Commonly confused FAQ topics');
    }

    public function test_non_admin_users_cannot_open_chatbot_analytics(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('admin.chatbot.analytics'))
            ->assertForbidden();
    }

    public function test_analytics_counts_faq_answers_unanswered_questions_and_clarifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();

        $this->createLog([
            'user_message' => 'How much is a TOR?',
            'matched_faq_id' => $faq->id,
            'intent_type' => 'faq',
            'confidence_score' => 0.9,
        ]);
        $this->createLog([
            'user_message' => 'How much is the transcript?',
            'matched_faq_id' => $faq->id,
            'intent_type' => 'faq',
            'confidence_score' => 0.8,
        ]);
        $this->createLog([
            'user_message' => 'Can I apply for a scholarship?',
            'intent_type' => 'unanswered',
            'review_status' => 'pending',
            'confidence_score' => 0,
        ]);
        $this->createLog([
            'user_message' => 'How much is the TOR and where can I pay?',
            'intent_type' => 'compound_clarification',
            'review_status' => 'ambiguous',
            'candidate_faq_ids' => [$faq->id],
            'confidence_score' => 0.8,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertOk()
            ->assertSee('1 unique session')
            ->assertSee('Commonly confused FAQ topics')
            ->assertSee('How much is a TOR?');
    }

    public function test_unanswered_questions_with_case_and_punctuation_variations_are_grouped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createLog([
            'user_message' => 'Can I apply for a scholarship?',
            'intent_type' => 'unanswered',
            'review_status' => 'pending',
        ]);
        $this->createLog([
            'user_message' => 'can i apply for a scholarship',
            'intent_type' => 'unanswered',
            'review_status' => 'dismissed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertOk()
            ->assertSee('apply for a scholarship')
            ->assertSee('2', false);
    }

    public function test_analytics_shows_faq_pairs_that_repeat_in_clarifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $feesFaq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $paymentFaq = ChatbotFaq::where('category', 'payment')->firstOrFail();

        foreach ([1, 2] as $number) {
            $this->createLog([
                'user_message' => 'How much is the TOR and where can I pay? ' . $number,
                'intent_type' => 'compound_clarification',
                'review_status' => 'ambiguous',
                'candidate_faq_ids' => [$feesFaq->id, $paymentFaq->id],
                'confidence_score' => 0.8,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertOk()
            ->assertSee($feesFaq->question)
            ->assertSee($paymentFaq->question)
            ->assertSee('2 times');
    }

    public function test_low_confidence_faq_matches_are_flagged_only_after_three_matches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();

        foreach ([0.4, 0.5, 0.6] as $score) {
            $this->createLog([
                'user_message' => 'TOR price variation',
                'matched_faq_id' => $faq->id,
                'intent_type' => 'faq',
                'confidence_score' => $score,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertOk()
            ->assertSee('FAQs needing a closer keyword review')
            ->assertSee($faq->question)
            ->assertSee('50.0%');
    }


    public function test_selected_period_excludes_older_interactions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createLog([
            'user_message' => 'Recent unanswered question for analytics',
            'intent_type' => 'unanswered',
            'review_status' => 'pending',
        ]);

        $oldLog = $this->createLog([
            'user_message' => 'Older test unanswered request',
            'intent_type' => 'unanswered',
            'review_status' => 'pending',
        ]);
        $oldLog->created_at = now()->subDays(60);
        $oldLog->updated_at = now()->subDays(60);
        $oldLog->save();

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => '7']))
            ->assertOk()
            ->assertSee('Recent unanswered question for analytics')
            ->assertDontSee('Older test unanswered request');
    }

    private function createLog(array $overrides = []): ChatbotLog
    {
        return ChatbotLog::create(array_merge([
            'session_id' => 'phase-three-session',
            'user_message' => 'Phase three analytics test message',
            'bot_response' => 'Test response',
            'review_status' => null,
            'intent_type' => 'help',
            'confidence_score' => 1.0,
        ], $overrides));
    }
}