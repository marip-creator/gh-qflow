<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('chatbot', function (Request $request) {
            // Authenticated requesters receive an individual bucket. Guests are
            // bucketed by their web session so users behind the same campus IP
            // do not consume one another's normal-use allowance.
            $identity = $request->user()
                ? 'user:' . $request->user()->getAuthIdentifier()
                : 'session:' . (
                    $request->hasSession()
                        ? $request->session()->getId()
                        : $request->ip()
                );

            return Limit::perMinute(30)
                ->by('chatbot:' . $identity)
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'You are sending chatbot messages too quickly. Please wait a moment and try again.',
                    ], 429, $headers);
                });
        });
    }
}