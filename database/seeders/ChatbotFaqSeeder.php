<?php

namespace Database\Seeders;

use App\Models\ChatbotFaq;
use Illuminate\Database\Seeder;

class ChatbotFaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'category' => 'fees',
                'keywords' => 'tor, transcript, magkano, how much, fee, fees, price, cost',
                'question' => 'How much is a TOR?',
                'answer' => 'According to the current QFlow FAQ, a TOR costs ₱150. Processing takes 3–5 working days. Please confirm the latest fee with the Records Office before paying.',
            ],
            [
                'category' => 'payment',
                'keywords' => 'payment, cashier, bayad, processing time, pay, paying, how long',
                'question' => 'How long does payment processing take?',
                'answer' => 'The current QFlow FAQ says cashier processing usually takes 10–15 minutes, depending on the queue. Actual waiting time may vary.',
            ],
            [
                'category' => 'schedule',
                'keywords' => 'hours, office hours, open, saturday, bukas, oras, schedule, operating hours, closing time',
                'question' => 'What are your office hours?',
                'answer' => 'The current QFlow FAQ lists office hours as Monday to Friday, 8:00 AM to 5:00 PM, and closed on weekends. Please check with the school for holiday or special schedules.',
            ],
            [
                'category' => 'queue',
                'keywords' => 'queue, process, steps, records, accounting, cashier, how does qflow work, transaction',
                'question' => 'How does the QFlow queue process work?',
                'answer' => 'QFlow organizes service transactions through the Records, Accounting, and Cashier stations. Follow the instructions shown on your ticket and the Now Serving display. Your required stations depend on the service you requested.',
            ],
            [
                'category' => 'ticket',
                'keywords' => 'ticket, number, queue number, status, waiting, position, track, where is my ticket',
                'question' => 'How can I check my ticket status?',
                'answer' => 'Use the ticket status page and enter or open the ticket number provided after submitting your request. The public Now Serving display also shows currently called tickets.',
            ],
        ];

        foreach ($faqs as $faq) {
            ChatbotFaq::updateOrCreate(
                ['question' => $faq['question']],
                array_merge($faq, ['is_active' => true])
            );
        }
    }
}
