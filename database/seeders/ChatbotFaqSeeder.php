<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChatbotFaq;

class ChatbotFaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'category' => 'fees',
                'keywords' => 'tor, transcript, magkano, how much, fee',
                'question' => 'How much is a TOR?',
                'answer' => 'A TOR costs ₱150. Processing takes 3–5 working days.',
            ],
            [
                'category' => 'payment',
                'keywords' => 'payment, cashier, bayad, processing time',
                'question' => 'How long does payment processing take?',
                'answer' => 'Cashier processing usually takes 10-15 minutes depending on the queue.',
            ],
            [
                'category' => 'schedule',
                'keywords' => 'hours, open, saturday, bukas, oras',
                'question' => 'What are your office hours?',
                'answer' => 'We are open Monday to Friday, 8:00 AM to 5:00 PM. We are closed on weekends.',
            ],
        ];

        foreach ($faqs as $faq) {
            ChatbotFaq::create(array_merge($faq, ['is_active' => true]));
        }
    }
}