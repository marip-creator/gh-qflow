<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->string('intent_type', 50)->nullable()->after('review_status')->index();
            $table->decimal('confidence_score', 6, 3)->nullable()->after('intent_type');
            $table->json('candidate_faq_ids')->nullable()->after('confidence_score');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->dropIndex(['intent_type']);
            $table->dropColumn(['intent_type', 'confidence_score', 'candidate_faq_ids']);
        });
    }
};
