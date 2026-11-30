<?php

namespace Tests\Feature;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\User;
use Database\Seeders\ChatbotFaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChatbotFaqSeeder::class);
    }

    public function test_admin_faq_page_lists_ambiguous_questions_and_their_candidate_faqs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $log = $this->createAmbiguousLog([$faq->id]);

        $this->actingAs($admin)
            ->get(route('admin.faqs'))
            ->assertOk()
            ->assertSee('Ambiguous Questions')
            ->assertSee($log->user_message)
            ->assertSee($faq->question)
            ->assertSee('Mark as Reviewed');
    }

    public function test_admin_can_mark_an_ambiguous_question_as_reviewed_without_assigning_a_faq(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $log = $this->createAmbiguousLog([$faq->id]);

        $this->actingAs($admin)
            ->post(route('admin.faqs.ambiguous.review', $log))
            ->assertRedirect(route('admin.faqs'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $log->id,
            'review_status' => 'reviewed',
            'matched_faq_id' => null,
        ]);
    }

    public function test_admin_can_dismiss_an_ambiguous_question(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $log = $this->createAmbiguousLog([]);

        $this->actingAs($admin)
            ->post(route('admin.faqs.ambiguous.dismiss', $log))
            ->assertRedirect(route('admin.faqs'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $log->id,
            'review_status' => 'dismissed',
        ]);
    }

    public function test_non_admin_users_cannot_review_ambiguous_questions(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $log = $this->createAmbiguousLog([]);

        $this->actingAs($student)
            ->post(route('admin.faqs.ambiguous.review', $log))
            ->assertForbidden();

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $log->id,
            'review_status' => 'ambiguous',
        ]);
    }

    public function test_ambiguous_review_action_does_not_change_pending_unanswered_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $log = ChatbotLog::create([
            'session_id' => 'phase-two-pending-session',
            'user_message' => 'Can I apply for a scholarship through QFlow?',
            'bot_response' => 'No verified FAQ was found.',
            'review_status' => 'pending',
            'intent_type' => 'unanswered',
            'confidence_score' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.faqs.ambiguous.review', $log))
            ->assertRedirect(route('admin.faqs'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('chatbot_logs', [
            'id' => $log->id,
            'review_status' => 'pending',
        ]);
    }

    private function createAmbiguousLog(array $candidateFaqIds): ChatbotLog
    {
        return ChatbotLog::create([
            'session_id' => 'phase-two-ambiguous-session',
            'user_message' => 'How much is the TOR and where can I pay?',
            'bot_response' => 'I can help with both topics. Which would you like me to answer first?',
            'review_status' => 'ambiguous',
            'intent_type' => 'compound_clarification',
            'confidence_score' => 0.8,
            'candidate_faq_ids' => $candidateFaqIds,
        ]);
    }
}