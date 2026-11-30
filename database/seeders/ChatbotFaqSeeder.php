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

                'keywords' => implode(', ', [
                    'tor fee',
                    'tor fees',
                    'tor price',
                    'tor cost',
                    'how much is a tor',
                    'price of transcript',
                    'price transcript',
                    'cost of transcript',
                    'magkano ang tor',
                    'presyo ng tor',
                    'bayad sa tor',
                ]),

                'question' => 'How much is a TOR?',

                'answer' => 'The fee for a Transcript of Records (TOR) should be confirmed with the Records Office, as document fees may depend on the requested document and current school policies. Please verify the amount before making a payment.',
            ],

            [
                'category' => 'payment',

                'keywords' => implode(', ', [
                    'payment process',
                    'payment procedure',
                    'payment confirmation',
                    'payment processing',
                    'how to pay',
                    'where to pay',
                    'where can i pay',
                    'pay document fee',
                    'pay for documents',
                    'cashier payment',
                    'cashier transaction',
                    'how do i pay',
                    'paano magbayad',
                    'saan magbabayad',
                    'proseso ng bayad',
                    'kumpirmasyon ng bayad',
                ]),

                'question' => 'How long does payment processing take?',

                'answer' => 'Follow the payment instructions provided for your requested school service. If your transaction requires payment, proceed to the designated Cashier station and keep your payment receipt or proof of payment. For payment concerns or confirmation, coordinate with the Cashier or the appropriate school office.',
            ],

            [
                'category' => 'schedule',

                'keywords' => implode(', ', [
                    'office hours',
                    'working hours',
                    'operating hours',
                    'office schedule',
                    'records office hours',
                    'registrar office hours',
                    'cashier office hours',
                    'accounting office hours',
                    'what time does the office open',
                    'what time does the office close',
                    'saturday office hours',
                    'sunday office hours',
                    'is the office open on saturday',
                    'is the office open on sunday',
                    'oras ng opisina',
                    'anong oras bukas',
                    'anong oras nagsasara',
                    'bukas ba ng sabado',
                    'bukas ba ng linggo',
                ]),

                'question' => 'What are your office hours?',

                'answer' => 'The Records, Cashier, and Accounting stations follow the same schedule: Monday to Friday, 8:00 AM to 5:00 PM; Saturday, 8:00 AM to 12:00 PM; and Sunday, closed. Please check official school announcements for holiday or special schedule changes.',
            ],

            [
                'category' => 'queue',

                'keywords' => implode(', ', [
                    'qflow process',
                    'how qflow works',
                    'how does qflow work',
                    'how qflow work',
                    'queue process',
                    'queue system process',
                    'transaction process',
                    'service process',
                    'steps in qflow',
                    'how to use qflow',
                    'how does the queue work',
                    'records accounting cashier',
                    'records station',
                    'accounting station',
                    'cashier station',
                    'proseso ng pila',
                    'paano gamitin ang qflow',
                    'proseso ng transaksyon',
                ]),

                'question' => 'How does the QFlow queue process work?',

                'answer' => 'QFlow helps organize school service transactions through the designated service stations, such as Records, Accounting, and Cashier. Submit your service request and follow the instructions associated with your ticket. The stations you need to visit depend on the type of service requested. Check the Now Serving display for queue updates.',
            ],

            [
                'category' => 'ticket',

                'keywords' => implode(', ', [
                    'ticket status',
                    'check ticket status',
                    'track my ticket',
                    'track ticket',
                    'ticket number',
                    'queue number',
                    'queue status',
                    'waiting number',
                    'waiting position',
                    'now serving',
                    'called ticket',
                    'ticket progress',
                    'where is my ticket',
                    'how to check my ticket',
                    'status ng ticket',
                    'numero ng pila',
                    'tingnan ang ticket',
                    'nasaan ang ticket ko',
                ]),

                'question' => 'How can I check my ticket status?',

                'answer' => 'Use the ticket status feature in QFlow to check the progress of your submitted request. Keep your ticket number available when checking your transaction. You may also refer to the public Now Serving display to see which tickets are currently being called.',
            ],

            [
                'category' => 'requirements',

                'keywords' => implode(', ', [
                    'requirements for tor',
                    'tor requirements',
                    'documents needed for tor',
                    'documents required for tor',
                    'what do i need for tor',
                    'what do i need to request a tor',
                    'what are the requirements',
                    'requirements for transcript',
                    'transcript requirements',
                    'needed documents',
                    'required documents',
                    'requirements to request tor',
                    'requirements to get tor',
                    'mga requirements sa tor',
                    'ano ang requirements',
                    'mga dokumentong kailangan',
                ]),

                'question' => 'What are the requirements for requesting a TOR?',

                'answer' => 'The exact requirements for requesting a Transcript of Records (TOR) should be confirmed with the Records Office. Please contact the office before submitting your request to verify the required documents and any applicable conditions.',
            ],

            [
                'category' => 'contact',

                'keywords' => implode(', ', [
                    'records contact',
                    'records office contact',
                    'registrar contact',
                    'registrar phone number',
                    'records phone number',
                    'contact records',
                    'contact registrar',
                    'call records office',
                    'call registrar',
                    'registrar number',
                    'records number',
                    'numero ng registrar',
                    'contact ng registrar',
                ]),

                'question' => 'How can I contact the Records or Registrar Office?',

                'answer' => 'You may contact the Registrar Office using the following numbers: 0995-794-4199 or 0995-412-7418. The office schedule is Monday to Friday, 8:00 AM to 5:00 PM, and Saturday, 8:00 AM to 12:00 PM. The office is closed on Sunday.',
            ],

            [
                'category' => 'contact',

                'keywords' => implode(', ', [
                    'cashier contact',
                    'cashier phone number',
                    'cashier number',
                    'contact cashier',
                    'call cashier',
                    'cashier telephone',
                    'cashier contact number',
                    'numero ng cashier',
                    'contact ng cashier',
                ]),

                'question' => 'How can I contact the Cashier Office?',

                'answer' => 'You may contact the Cashier Office at 0961-884-1264. Its schedule is Monday to Friday, 8:00 AM to 5:00 PM, and Saturday, 8:00 AM to 12:00 PM. The office is closed on Sunday.',
            ],

            [
                'category' => 'contact',

                'keywords' => implode(', ', [
                    'accounting contact',
                    'accounting phone number',
                    'accounting office contact',
                    'student accounting contact',
                    'student accounting number',
                    'contact accounting',
                    'call accounting',
                    'accounting telephone',
                    'accounting contact number',
                    'numero ng accounting',
                    'contact ng accounting',
                ]),

                'question' => 'How can I contact the Student\'s Accounting Office?',

                'answer' => 'You may contact the Student\'s Accounting Office at 0955-199-3021. Its schedule is Monday to Friday, 8:00 AM to 5:00 PM, and Saturday, 8:00 AM to 12:00 PM. The office is closed on Sunday.',
            ],
        ];

        foreach ($faqs as $faq) {
            ChatbotFaq::updateOrCreate(
                ['question' => $faq['question']],
                $faq
            );
        }
    }
}