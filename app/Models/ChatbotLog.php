<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotLog extends Model
{
    protected $fillable = [
        'session_id',
        'user_message',
        'matched_faq_id',
        'bot_response',
        'review_status',
        'intent_type',
        'confidence_score',
        'candidate_faq_ids',
    ];

    protected $casts = [
        'confidence_score' => 'float',
        'candidate_faq_ids' => 'array',
    ];

    public function faq()
    {
        return $this->belongsTo(ChatbotFaq::class, 'matched_faq_id');
    }
}