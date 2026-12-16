<?php

namespace Tests\Feature;

use App\Models\ChatbotFaq;
use App\Models\ChatbotLog;
use App\Models\User;
use Database\Seeders\ChatbotFaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChatbotFaqSeeder::class);
    }

    public function test_admin_can_add_a_reviewed_phrase_to_an_active_faq_without_replacing_existing_keywords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $originalKeywords = $faq->keywords;

        $response = $this->actingAs($admin)->post(route('admin.chatbot.keywords.store'), [
            'faq_id' => $faq->id,
            'keyword_phrase' => 'transcript document cost',
            'period' => 'all',
        ]);

        $response->assertRedirect(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertSessionHas('success');

        $faq->refresh();
        $this->assertStringContainsString($originalKeywords, $faq->keywords);
        $this->assertStringContainsString('transcript document cost', $faq->keywords);
    }

    public function test_duplicate_keyword_phrase_is_not_added_twice(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $originalKeywords = $faq->keywords;

        $this->actingAs($admin)->post(route('admin.chatbot.keywords.store'), [
            'faq_id' => $faq->id,
            'keyword_phrase' => 'TOR price!',
            'period' => '30',
        ])->assertRedirect(route('admin.chatbot.analytics', ['period' => '30']))
            ->assertSessionHas('status');

        $this->assertSame($originalKeywords, $faq->fresh()->keywords);
    }

    public function test_inactive_faq_cannot_receive_a_keyword_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();
        $faq->update(['is_active' => false]);

        $this->actingAs($admin)->post(route('admin.chatbot.keywords.store'), [
            'faq_id' => $faq->id,
            'keyword_phrase' => 'transcript document cost',
        ])->assertSessionHasErrors('faq_id');

        $this->assertStringNotContainsString('transcript document cost', $faq->fresh()->keywords);
    }

    public function test_non_admin_user_cannot_add_faq_keywords(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();

        $this->actingAs($student)
            ->post(route('admin.chatbot.keywords.store'), [
                'faq_id' => $faq->id,
                'keyword_phrase' => 'transcript document cost',
            ])
            ->assertForbidden();

        $this->assertStringNotContainsString('transcript document cost', $faq->fresh()->keywords);
    }

    public function test_analytics_displays_keyword_improvement_controls_for_unanswered_patterns(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();

        ChatbotLog::create([
            'session_id' => 'phase-four-session',
            'user_message' => 'Can I get a transcript document cost?',
            'bot_response' => 'I could not find a verified answer.',
            'review_status' => 'pending',
            'intent_type' => 'unanswered',
            'confidence_score' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.chatbot.analytics', ['period' => 'all']))
            ->assertOk()
            ->assertSee('Use this wording to improve an existing FAQ')
            ->assertSee('Can I get a transcript document cost?')
            ->assertSee($faq->question)
            ->assertSee('Add keyword phrase');
    }

    public function test_keyword_phrase_is_limited_to_120_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faq = ChatbotFaq::where('category', 'fees')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.chatbot.keywords.store'), [
            'faq_id' => $faq->id,
            'keyword_phrase' => str_repeat('long ', 30),
        ])->assertSessionHasErrors('keyword_phrase');

        $this->assertStringNotContainsString('long long long', $faq->fresh()->keywords);
    }
}