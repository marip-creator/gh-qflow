<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatbotRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_is_limited_to_thirty_chatbot_requests_per_minute(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson(route('api.chatbot'), [
                'message' => 'Hello',
            ])->assertOk();
        }

        $this->postJson(route('api.chatbot'), [
            'message' => 'Hello',
        ])
            ->assertTooManyRequests()
            ->assertJsonPath(
                'message',
                'You are sending chatbot messages too quickly. Please wait a moment and try again.'
            );
    }

    public function test_guest_session_is_rate_limited_without_using_a_shared_ip_bucket(): void
    {
        // Create one guest session and explicitly send its session cookie with
        // JSON requests. Laravel's postJson helper omits cookies by default
        // unless withCredentials() is enabled.
        $this->withSession(['chatbot_rate_limit_test' => 'guest-session']);

        $sessionId = app('session')->driver()->getId();

        $this->withCredentials()
            ->withCookie(config('session.cookie'), $sessionId);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson(route('api.chatbot'), [
                'message' => 'Hello',
            ])->assertOk();
        }

        $this->postJson(route('api.chatbot'), [
            'message' => 'Hello',
        ])
            ->assertTooManyRequests()
            ->assertJsonPath(
                'message',
                'You are sending chatbot messages too quickly. Please wait a moment and try again.'
            );

        // A different guest session from the same test client/IP must receive
        // its own allowance rather than sharing the first session's bucket.
        $this->withCookie(config('session.cookie'), Str::random(40));

        $this->postJson(route('api.chatbot'), [
            'message' => 'Hello',
        ])->assertOk();
    }

    public function test_chatbot_rate_limit_is_scoped_to_each_authenticated_user(): void
    {
        $firstUser = User::factory()->create(['role' => 'student']);
        $secondUser = User::factory()->create(['role' => 'student']);

        $this->actingAs($firstUser);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson(route('api.chatbot'), [
                'message' => 'Hello',
            ])->assertOk();
        }

        $this->postJson(route('api.chatbot'), [
            'message' => 'Hello',
        ])->assertTooManyRequests();

        $this->actingAs($secondUser);

        $this->postJson(route('api.chatbot'), [
            'message' => 'Hello',
        ])->assertOk();
    }
}